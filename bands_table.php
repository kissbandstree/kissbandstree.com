<?php require_once __DIR__ . '/content.php'; ?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_bands.php"); ?>

  <?php
  // Fetch all filenames in the bands folder
  $bands = content_glob('bands/*.txt');
  ?>

  <div class="standard colored content-frame">
    <?php echo "Entries: " . count($bands) . ". Showing: <span id='visibleEntries'>" . count($bands) . "</span>. Table is sortable."; ?>
  </div>

  <?php require_once($_SERVER['DOCUMENT_ROOT'] . "/filter.php"); render_member_filter(); ?>

  <div class="table-container">
    <table class="bands-table sortable over" id="filter_table" data-sort-reindex-col="0">
      <thead>
        <tr style="height: 45px;">
          <th class="not-wrap" data-sort-type="number"><span title="Alphabetical number">#</span></th>
          <th class="not-wrap sorttable_nosort" data-table-photo-column="medium"><span title="Picture">Pic.</span></th>
          <th class="not-wrap band" data-sort-type="text" data-sort-default="asc"><span title="Band name">Band</span></th>
          <th class="not-wrap" data-sort-type="year"><span title="Year">Year</span></th>
          <th class="not-wrap with" data-sort-type="text"><span title="Played with what Kiss member">With</span></th>
          <th class="not-wrap" data-sort-type="number"><span title="Number of members in lineup">Members</span></th>
          <th class="not-wrap" data-sort-type="date-dmy"><span title="Entry created or modified">Entry</span></th>
        </tr>
      </thead>
      <tbody>
        <?php
        // Loop through all the files in the bands folder
        foreach ($bands as $i => $file) {
          $contents = content_file($file);
          $members_attr = htmlspecialchars(trim($contents[5]), ENT_QUOTES, 'UTF-8');
          $basename = basename($file, ".txt");

          // Process the list of names
          $list = explode(',', $contents[5]);
          $list = array_map('trim', $list);
          $lineup = array_filter(array_slice($contents, 6), function ($member) {
            return strpos($member, ' - ') !== false;
          });
          $member_count = count($lineup);

          // Produce the link(s) by dynamically generating slugs
          $links = [];
          foreach ($list as $name) {
            $slug = strtolower(str_replace(
              [" ", ".", "'", "-", "[", "]"],
              ["_", "", "", "_", "", ""],
              $name
            ));
            $links[] = "<a href='/artist?a=$slug'>$name</a>";
          }

          // Output table rows
          echo "<tr data-members='" . $members_attr . "'>";
          echo "<td class='not-wrap' style='text-align: right;'>" . ($i + 1) . "</td>";

          $photo = 'photos_bands/' . $basename . '.png';
          if (content_exists($photo)) {
            $photoUrl = content_versioned_image_url($photo);
            echo "<td class='not-wrap' data-table-photo><a href='/band?a=$basename'><img src='$photoUrl' alt='band' class='bitmap'></a></td>";
          } else {
            echo "<td class='not-wrap' data-table-photo><a href='/band?a=$basename'><img src='img/band.png' alt='band' class='bitmap'></a></td>";
          }

          echo "<td class='not-wrap' style='text-align: left;' title='" . htmlspecialchars(trim($contents[0]), ENT_QUOTES, 'UTF-8') . "'><a href='/band?a=" . htmlspecialchars($basename, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars(trim($contents[0]), ENT_QUOTES, 'UTF-8') . "</a></td>";

          $year_text = trim($contents[1]);
          echo "<td class='not-wrap' style='text-align: left;' title='" . htmlspecialchars($year_text, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($year_text, ENT_QUOTES, 'UTF-8') . "</td>";

          echo "<td class='not-wrap' style='text-align: left;' title='" . trim($contents[5]) . "'>" . implode(', ', $links) . "</td>";

          echo "<td class='not-wrap' data-sort-value='" . $member_count . "'>" . $member_count . "</td>";

          $entry_ts = get_band_mtime($basename);
          echo "<td class='not-wrap' data-sort-value='" . $entry_ts . "'>" . date('d-m-Y', $entry_ts) . "</td>";

          echo "</tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>
