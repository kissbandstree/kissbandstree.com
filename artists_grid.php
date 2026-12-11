<?php
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/directory-card.php';
require_once __DIR__ . '/filter.php';
$files = content_glob('artists/*.txt');
?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_artists.php"); ?>

  <div class="standard colored content-frame">
    <span id="totalEntries">Entries: <?= count($files) ?>.&nbsp;</span>
    <span>Showing: <span id="visibleEntries"><?= count($files) ?></span>.&nbsp;</span>
    <span>Sorting is alphabetical.</span>
  </div>

  <?php render_member_filter(); ?>

  <div class="directory-grid directory-grid--artists" id="grid-container">
    <?php
    foreach ($files as $file) {
      $slug = basename($file, '.txt');
      $lines = content_file($file, FILE_IGNORE_NEW_LINES);
      $name = trim($lines[0]);
      $photo = 'photos_artists/' . $slug . '.png';
      $photo = content_exists($photo) ? content_versioned_image_url($photo) : 'img/artist_small.png';

      $lineups = array_unique(array_filter(array_map('trim', content_file('bands_list/' . $slug . '.txt') ?: []), 'strlen'));
      $count = count($lineups);
      $details = [trim($lines[1] ?? ''), $count > 0 ? $count . ($count === 1 ? ' lineup' : ' lineups') : ''];
      $members = get_artist_collaborator_members($slug);
      render_directory_card('/artist?a=' . rawurlencode($slug), $photo, $name, $details, $members);
    }
    ?>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>
