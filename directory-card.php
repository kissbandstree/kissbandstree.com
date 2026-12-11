<?php

/** Render a compact Grid card without changing the member-filter contract. */
function render_directory_card(string $url, string $photo, string $name, array $details, array $members): void
{
  $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
  ?>
  <article class="directory-card" data-members="<?= $escape(implode(', ', $members)) ?>">
    <a href="<?= $escape($url) ?>">
      <img src="<?= $escape($photo) ?>" alt="" class="bitmap" loading="lazy" decoding="async">
      <h3><?= $escape($name) ?></h3>
      <?php foreach ($details as $detail): ?>
        <?php if ($detail !== ''): ?>
          <p><?= $escape($detail) ?></p>
        <?php endif; ?>
      <?php endforeach; ?>
    </a>
  </article>
  <?php
}
