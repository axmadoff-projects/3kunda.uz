<?php
/** Honest 404 (status set in index.php). */
page_head($t['nf_title'] . ' | 3kunda', $t['nf_p'], '');
?>
<main class="pg nf">
  <h1><?= h($t['nf_title']) ?></h1>
  <p class="pg__lead"><?= h($t['nf_p']) ?></p>
  <?= btn(page_url($lang, ''), $t['back']) ?>
</main>
<?php page_foot();
