<?php
require_once __DIR__ . '/content.php';
require_once('functions.php');

// Get band slug from URL
$band = isset($_GET['a']) ? $_GET['a'] : '';
$file_path = 'bands/' . $band . '.txt';

// Fail fast if file is missing
if (!content_exists($file_path)) {
  http_response_code(404);
  die("<h2>Band file not found: " . htmlspecialchars($band) . "</h2>");
}

// Load contents
$contents = content_file($file_path, FILE_IGNORE_NEW_LINES);

// Thumbnail
// Absolute (for OG in head.php)
$siteUrl = "https://kissbandstree.com/";
// Relative (for inline <img>)
$imgThumb = content_exists("photos_bands_large/$band.png")
  ? "photos_bands_large/$band.png"
  : "img/band.png";
// Keep $thumb as absolute because head.php expects it for og:image
$thumb = $siteUrl . $imgThumb;

// Use a new browser cache key when the displayed photo is replaced.
$photoModified = content_mtime($imgThumb);
$inlinePhoto = $photoModified > 0 ? $imgThumb . '?v=' . $photoModified : $imgThumb;

// Title and lineup
$pagetitle = trim($contents[0]);
$lineup = array_slice($contents, 6);

// Get all bands for next/prev and make ordering stable
$bands = content_glob('bands/*.txt');
sort($bands, SORT_NATURAL | SORT_FLAG_CASE);

$current_index = array_search($file_path, $bands, true);
if ($current_index === false) {
  $current_index = 0;
}

$next_index = ($current_index + 1) % count($bands);
$prev_index = ($current_index - 1 + count($bands)) % count($bands);
$next_band = basename($bands[$next_index], '.txt');
$prev_band = basename($bands[$prev_index], '.txt');

// Precompute band slugs for JS without PHP 7.4 arrow functions
$band_slugs = array_map(function ($b) {
  return basename($b, '.txt');
}, $bands);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_bands.php"); ?>



  <div class="standard colored">
    <?php echo "<h2 class='site-page-title'>" . htmlspecialchars($pagetitle) . " [" . htmlspecialchars(trim($contents[1])) . "]</h2>"; ?>
  </div>


  <div class="skip-buttons colored">
    <span id="skip-left-btn" class="skip-button">
      <a href="band?a=<?= htmlspecialchars($prev_band) ?>" title="Previous">
        <svg class="icons">
          <use href="icons.svg#skip_left"></use>
        </svg>
      </a>
    </span>

    <span id="play-btn" class="playButton">
      <a href="#" id="playPauseBtn" title="Play">
        <svg class="icons">
          <use href="icons.svg#play"></use>
        </svg>
      </a>
    </span>

    <span id="skip-right-btn" class="skip-button">
      <a href="band?a=<?= htmlspecialchars($next_band) ?>" title="Next">
        <svg class="icons">
          <use href="icons.svg#skip_right"></use>
        </svg>
      </a>
    </span>
  </div>




  <script>
    let isPlaying = localStorage.getItem('isPlaying') === 'true';
    let playInterval;
    let shouldResumeOnNextPage = false;
    const playButton = document.getElementById('playPauseBtn');

    const bands = <?= json_encode($band_slugs) ?>;
    const currentIndex = bands.indexOf(<?= json_encode($band) ?>);

    function navigateToNextBand() {
      const nextBand = bands[(currentIndex + 1) % bands.length];
      shouldResumeOnNextPage = true;
      localStorage.setItem('currentBand', nextBand);
      window.location.href = 'band?a=' + nextBand;
    }

    function setPlayIcon(state) {
      playButton.classList.toggle('button-on', state === 'pause');
      playButton.setAttribute('title', state === 'play' ? 'Play' : 'Pause');
    }

    function togglePlay() {
      if (isPlaying) {
        clearInterval(playInterval);
        setPlayIcon('play');
        isPlaying = false;
        shouldResumeOnNextPage = false;
        localStorage.setItem('isPlaying', 'false');
      } else {
        playInterval = setInterval(navigateToNextBand, 5000);
        setPlayIcon('pause');
        isPlaying = true;
        shouldResumeOnNextPage = false;
        localStorage.setItem('isPlaying', 'true');
      }
    }

    playButton.addEventListener('click', e => {
      e.preventDefault();
      togglePlay();
    });

    function stopPlayback() {
      if (isPlaying) {
        clearInterval(playInterval);
        setPlayIcon('play');
        isPlaying = false;
        localStorage.setItem('isPlaying', 'false');
      }

      shouldResumeOnNextPage = false;
    }

    document.querySelector('#skip-left-btn a').addEventListener('click', stopPlayback);
    document.querySelector('#skip-right-btn a').addEventListener('click', stopPlayback);

    window.addEventListener('pagehide', function() {
      if (!shouldResumeOnNextPage) {
        stopPlayback();
      }
    });

    if (isPlaying) {
      setPlayIcon('pause');
      playInterval = setInterval(navigateToNextBand, 5000);
    } else {
      setPlayIcon('play');
    }
  </script>

  <div class="top-line">
    <svg class="icons" aria-hidden="true">
      <title>Photo</title>
      <use href="icons.svg#photo"></use>
    </svg>

    <h2>Lineup photo</h2>

    <svg class="icons show-pointer no-margin"
      onclick="toggleDiv('lineupPhotoContainer')"
      tabindex="0" aria-label="Toggle lineup photo">
      <title>Collapse</title>
      <use href="icons.svg#triangle_down"></use>
    </svg>
  </div>

  <div class="image-container" id="lineupPhotoContainer">
    <img src="<?= htmlspecialchars($inlinePhoto) ?>" title="<?= htmlspecialchars($pagetitle) ?>" class="bitmap full" loading="lazy">
  </div>

  <div class="standard colored">
    <?php
    foreach ($lineup as $member) {
      if (strpos($member, ' - ') !== false) {
        [$name, $instrument] = array_map('trim', explode(' - ', $member, 2));
        $slug = sanitize_artist_slug($name);
        $path = "artists/$slug.txt";
        $safeName = htmlspecialchars($name);
        $safeInstr = htmlspecialchars($instrument);

        $link = ($name === 'unknown' || !content_exists($path))
          ? $safeName
          : "<a href=\"/artist?a=$slug\">$safeName</a>";

        echo "<h2>$link - $safeInstr</h2>";
      }
    }
    ?>
  </div>

  <div class="standard">
    <?php
    $url = trim($contents[2]);
    if ($url) {
      $nice = preg_replace('#^https?://#i', '', $url);
      echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#world"></use></svg>';
      echo "URL: <a href='" . htmlspecialchars($url) . "'>" . htmlspecialchars($nice) . external_link_icon($url) . "</a><br>";
    }

    $facebook = trim($contents[3]);
    if ($facebook) {
      $fbUrl = 'https://facebook.com/' . ltrim($facebook, '/');
      echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#facebook"></use></svg>';
      echo "Facebook: <a href='" . htmlspecialchars($fbUrl) . "'>" . htmlspecialchars($facebook) . external_link_icon($fbUrl) . "</a><br>";
    }

    $with_kiss = array_map('trim', explode(',', $contents[5]));
    $links = array_map(function ($name) {
      $slug = sanitize_artist_slug($name);
      return "<a href='/artist?a=$slug'>" . htmlspecialchars($name) . "</a>";
    }, $with_kiss);

    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#person"></use></svg>';
    echo "With Kiss member: " . implode(', ', $links) . "<br><br>";

    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#tree"></use></svg>';
    echo "<a href=\"/tree?focus=" . urlencode($band) . "\">Show on tree</a><br><br>";

    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#calendar"></use></svg>';
    echo "Entry updated: " . date('d-m-Y.', get_band_mtime($band));
    ?>
  </div>

  <div class="top-line">
    <svg class="icons" aria-hidden="true">
      <title>Comments</title>
      <use href="icons.svg#speech"></use>
    </svg>

    <h2>Comments</h2>

    <svg class="icons show-pointer no-margin"
      onclick="toggleDiv('band-comments-container')"
      tabindex="0" aria-label="Toggle comments">
      <title>Collapse</title>
      <use href="icons.svg#triangle_down"></use>
    </svg>
  </div>

  <div class="standard colored content-frame" id="band-comments-container">
    <?php
    $comments_file = "bands_comments/$band.txt";
    if (content_exists($comments_file) && content_size($comments_file) > 0) {
      $comments_content = content_text($comments_file);
      echo nl2br(htmlspecialchars($comments_content)) . "<br><br>";
    } else {
      echo "No comments available.<br><br>";
    }
    ?>
  </div>

  <div class="standard">
    <h2>Photo credits</h2><br>
    <?php
    $credit_file = "bands_credits/$band.txt";
    $credits = content_exists($credit_file) ? content_file($credit_file, FILE_IGNORE_NEW_LINES) : [];

    function get_credit($array, $index)
    {
      return !empty($array[$index]) ? trim($array[$index]) : 'n/a';
    }

    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#quote"></use></svg>';
    echo "Description: " . htmlspecialchars(get_credit($credits, 0)) . "<br>";
    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#photo"></use></svg>';
    echo "Photographer: " . htmlspecialchars(get_credit($credits, 1)) . "<br>";

    $source = get_credit($credits, 2);
    $url = get_credit($credits, 3);
    echo '<svg class="entry-metadata-icon" aria-hidden="true"><use href="icons.svg#reference"></use></svg>';
    echo "Source: " . ($url && $url !== 'n/a'
      ? "<a href='" . htmlspecialchars($url) . "'>" . htmlspecialchars($source) . external_link_icon($url) . "</a>"
      : htmlspecialchars($source));
    ?>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>