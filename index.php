<?php require_once __DIR__ . '/content.php'; ?><!DOCTYPE html>
<html lang="en">

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
  <meta name="keywords" content="Kiss Bands Tree, Kiss, bands tree, KBT, Kiss family tree, Eric Singer, Bruce Kulick, Eric Carr, Peter Criss, Gene Simmons, Paul Stanley, Ace Frehley, Vinnie Vincent, Mark St. John, Tommy Thayer">
  <meta name="description" content="All the bands with members of the American rock band Kiss.">
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>

  <?php
  $bandFiles = content_glob('bands/*.txt');
  $artists = content_glob('artists/*.txt');
  ?>

  <section class="standard site-intro-frame">
    <p class="site-intro">All known bands with members of the American rock band Kiss. A band is listed if it played a concert or released a song. Follow the members from lineup to lineup <a href="/tree">on the tree</a>.</p>
  </section>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/news.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/lineups.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/members.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/search.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/last_band.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/last_artist.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/active_band.php"); ?>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/last_release.php"); ?>

  <div class="standard content-frame site-intro-frame">
    <div class="site-intro">
      <?php
      echo "Lineups: " . count($bandFiles) . ". Artists: " . count($artists) . ". ";
      echo nl2br(content_text("intro.txt"));
      ?>
    </div>
  </div>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>