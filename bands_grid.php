<?php
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/directory-card.php';
require_once __DIR__ . '/filter.php';
$files = content_glob('bands/*.txt');
?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc_bands.php"); ?>

  <div class="standard colored content-frame">
    <span id="totalEntries">Entries: <?= count($files) ?>.&nbsp;</span>
    <span>Showing: <span id="visibleEntries"><?= count($files) ?></span>.&nbsp;</span>
    <span>Sorting is alphabetical.</span>
  </div>

  <?php render_member_filter(); ?>

  <div class="directory-grid directory-grid--bands" id="grid-container">
    <?php
    foreach ($files as $file) {
      $slug = basename($file, '.txt');
      $lines = content_file($file, FILE_IGNORE_NEW_LINES);
      $name = trim($lines[0]);
      $photo = 'photos_bands/' . $slug . '.png';
      $photo = content_exists($photo) ? content_versioned_image_url($photo) : 'img/band_small.png';

      $members = array_filter(array_map('trim', explode(',', $lines[5] ?? '')), 'strlen');
      $details = [trim($lines[1] ?? ''), implode(', ', $members)];
      render_directory_card('/band?a=' . rawurlencode($slug), $photo, $name, $details, $members);
    }
    ?>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>
