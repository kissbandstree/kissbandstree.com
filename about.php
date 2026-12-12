<?php require_once __DIR__ . '/content.php'; ?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>

  <div class="top-line page-heading">
    <svg class="icons" aria-hidden="true" focusable="false">
      <title>About</title>
      <use href="icons.svg#about"></use>
    </svg>

    <h2>About</h2>

    <svg class="icons" aria-hidden="true" focusable="false">
      <title>About</title>
      <use href="icons.svg#about"></use>
    </svg>
  </div>

  <div class="standard colored">
    <h1>
      About tree
    </h1>
  </div>

  <div class="standard justify content-frame">
    <?php
    echo nl2br(htmlspecialchars(content_text("about_poster.txt")));
    ?>
  </div>

  <div class="standard colored">
    <h1>
      About website
    </h1>
  </div>

  <div class="standard justify content-frame">
    <?php
    echo nl2br(htmlspecialchars(content_text("about_website.txt")));
    ?>
  </div>

  <div class="standard colored">
    <h1>
      Known issues
    </h1>
  </div>

  <div class="standard justify content-frame">
    <?php
    echo nl2br(htmlspecialchars(content_text("issues.txt")));
    ?>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>