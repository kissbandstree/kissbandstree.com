<?php require_once __DIR__ . '/content.php'; ?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_releases_band.php"); ?>

  <?php
  require_once($_SERVER['DOCUMENT_ROOT'] . '/functions.php');

  $releaseFiles = content_glob('releases/band/*.txt');
  usort($releaseFiles, 'compare_release_files_by_date');
  ?>

  <div class="standard colored content-frame">
    <?php echo "Entries: " . count($releaseFiles) . ". Showing: <span id='visibleEntries'>" . count($releaseFiles) . "</span>. Table is sortable."; ?>
  </div>
  <?php require_once($_SERVER['DOCUMENT_ROOT'] . "/filter.php"); render_member_filter(); ?>

<div class="table-container">
    <table class="bands-table sortable over" id="filter_table" data-sort-reindex-col="0">
      <thead>
        <tr style="height: 45px;">
          <th class="not-wrap" data-sort-type="number"><span title="Chronological number">#</span></th>
          <th class="not-wrap sorttable_nosort" data-table-photo-column="medium"><span title="Picture">Pic.</span></th>
          <th class="not-wrap artist" data-sort-type="text"><span title="Artist name">Artist</span></th>
          <th class="not-wrap album" data-sort-type="text"><span title="Album name">Album</span></th>
          <th class="not-wrap date" data-sort-type="date-dmy" data-sort-default="asc"><span title="Release date">Date</span></th>
          <th class="not-wrap with" data-sort-type="text"><span title="Kiss members on record">With</span></th>
          <th class="not-wrap" data-sort-type="date-dmy"><span title="Entry created or modified">Entry</span></th>
        </tr>
      </thead>
      <tbody>
        <?php
        foreach ($releaseFiles as $i => $file) {
          $basename = basename($file, '.txt');
          $contents = content_file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

          $artist = trim($contents[0] ?? '');
          $album = trim($contents[1] ?? '');
          $date = trim($contents[2] ?? '');
          $members = trim($contents[3] ?? '');
          $membersAttr = htmlspecialchars($members, ENT_QUOTES, 'UTF-8');
          $memberLinks = [];
          foreach (array_filter(array_map('trim', explode(',', $members))) as $memberName) {
            $memberSlug = strtolower(str_replace(
              [" ", ".", "'", "-", "[", "]"],
              ["_", "", "", "_", "", ""],
              $memberName
            ));
            $memberLinks[] = '<a href="/artist?a=' . htmlspecialchars($memberSlug, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8') . '</a>';
          }

          $imgUrl = 'photos_releases/band/' . $basename . '.png';
          if (!content_exists($imgUrl)) {
            $imgUrl = 'img/album.png';
          }

          echo '<tr data-members="' . $membersAttr . '">';
          echo '<td class="not-wrap" style="text-align: right;">' . ($i + 1) . '</td>';
          echo '<td class="not-wrap" data-table-photo><a href="/release_band?a=' . htmlspecialchars($basename, ENT_QUOTES, 'UTF-8') . '"><img src="' . htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') . '" alt="release" class="bitmap"></a></td>';
          echo '<td class="not-wrap" style="text-align: left;" title="' . htmlspecialchars($artist, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($artist, ENT_QUOTES, 'UTF-8') . '</td>';
          echo '<td class="not-wrap" style="text-align: left;" title="' . htmlspecialchars($album, ENT_QUOTES, 'UTF-8') . '"><a href="/release_band?a=' . htmlspecialchars($basename, ENT_QUOTES, 'UTF-8') . '">"' . htmlspecialchars($album, ENT_QUOTES, 'UTF-8') . '"</a></td>';
          echo '<td class="not-wrap" style="text-align: left;" title="' . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</td>';
          echo '<td class="not-wrap" style="text-align: left;" title="' . $membersAttr . '">' . implode(', ', $memberLinks) . '</td>';
          echo '<td class="not-wrap">' . date('d-m-Y', content_mtime($file)) . '</td>';
          echo '</tr>';
        }
        ?>
      </tbody>
    </table>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>

