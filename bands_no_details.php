<?php require_once __DIR__ . '/content.php'; ?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_bands.php"); ?>

  <?php
  $bandFiles = content_glob('bands/*.txt'); // Assuming text files are in the "bands" folder
  ?>

  <div class="standard colored content-frame">
    <?php echo "Entries: " . count($bandFiles) . ". Sorting is chronological."; ?>
  </div>

  <?php
  // Function to process the band name and generate the link
  function generateBandLink($file_path)
  {
    // Read the bands list from the provided file path
    $bands_list = content_text($file_path);

    // Explode the bands list by newline to get each band name separately
    $bands_array = explode("\n", $bands_list);

    // Now you can use $bands_array variable, which contains an array of band names
    foreach ($bands_array as $band_name) {
      // Trim each band name to remove any leading/trailing whitespace
      $band_name = trim($band_name);

      // Remove specific characters from the band name
      $band_name_clean = str_replace(['#', "'", '-', '.', '?'], '', $band_name);

      // Skip empty lines or lines containing only whitespace
      if (empty($band_name_clean)) {
        continue;
      }

      // Remove everything starting from " [" and " /" (including these substrings)
      $band_name_clean = preg_replace('/\s*\[.*?\]|\s*\/.*?$/i', '', $band_name_clean);

      // Replace spaces with underscores and make the band name lowercase for the URL
      $band_url = 'band?a=' . urlencode(strtolower(str_replace('__', '_', str_replace(' ', '_', str_replace('&', 'and', $band_name_clean)))));

      // Output the band name as a link
      echo '<a href="' . $band_url . '">' . $band_name . '</a><br>';
    }
  }
  ?>

  <table class="standard">
    <thead><tr>
      <?php
      // Associative array with artist names and file paths
      $artists = array(
        'Gene Simmons' => 'bands_list/gene_simmons.txt',
        'Paul Stanley' => 'bands_list/paul_stanley.txt',
        'Peter Criss' => 'bands_list/peter_criss.txt',
        'Ace Frehley' => 'bands_list/ace_frehley.txt'
      );

      // Iterate through the first four artists and generate the band links
      foreach ($artists as $artist_name => $file_path) {
        echo '<th scope="col"><h1><a href="artist?a=' . urlencode(strtolower(str_replace(' ', '_', str_replace('.', '', $artist_name)))) . '">' . $artist_name . '</a></h1></th>';
      }
      echo '</tr></thead><tbody><tr>';
      foreach ($artists as $file_path) {
        echo '<td class="left-top not-wrap">';
        generateBandLink($file_path);
        echo '</td>';
      }
      ?>
    </tr>
    </tbody>
  </table>

  <br>

  <table class="standard">
    <thead><tr>
      <?php
      // Associative array with the next four artist names and file paths
      $artists_next = array(
        'Eric Carr' => 'bands_list/eric_carr.txt',
        'Vinnie Vincent' => 'bands_list/vinnie_vincent.txt',
        'Mark St. John' => 'bands_list/mark_st_john.txt',
        'Bruce Kulick' => 'bands_list/bruce_kulick.txt'
      );

      // Iterate through the next four artists and generate the band links
      foreach ($artists_next as $artist_name => $file_path) {
        echo '<th scope="col"><h1><a href="artist?a=' . urlencode(strtolower(str_replace(' ', '_', str_replace('.', '', $artist_name)))) . '">' . $artist_name . '</a></h1></th>';
      }
      echo '</tr></thead><tbody><tr>';
      foreach ($artists_next as $file_path) {
        echo '<td class="left-top not-wrap">';
        generateBandLink($file_path);
        echo '</td>';
      }
      ?>
    </tr>
    </tbody>
  </table>

  <br>

  <table class="standard">
    <thead><tr>
      <?php
      // Associative array with the last two artist names and file paths
      $artists_last = array(
        'Eric Singer' => 'bands_list/eric_singer.txt',
        'Tommy Thayer' => 'bands_list/tommy_thayer.txt'
      );

      // Iterate through the last two artists and generate the band links
      foreach ($artists_last as $artist_name => $file_path) {
        echo '<th scope="col"><h1><a href="artist?a=' . urlencode(strtolower(str_replace(' ', '_', str_replace('.', '', $artist_name)))) . '">' . $artist_name . '</a></h1></th>';
      }
      echo '<th scope="col"></th><th scope="col"></th></tr></thead><tbody><tr>';
      foreach ($artists_last as $file_path) {
        echo '<td class="left-top not-wrap">';
        generateBandLink($file_path);
        echo '</td>';
      }
      ?>
      <td class="left-top not-wrap">
        <br> <!-- Empty cell for the last table -->
      </td>
      <td class="left-top not-wrap">
        <br> <!-- Empty cell for the last table -->
      </td>
    </tr>
    </tbody>
  </table>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>