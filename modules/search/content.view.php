<?php
$link = LanaiMetadata::url($cfg, (int)$this->rs->fields['conId']);
?>

<div class="card mb-3 shadow-sm border-0">
  <div class="card-body">
    <h5 class="card-title fw-bold mb-2">
      <?= htmlspecialchars($this->rs->fields['conTitle']); ?>
    </h5>
    <p class="card-text">
      <a href="<?= htmlspecialchars($link); ?>" class="text-decoration-none text-primary">
        <?= htmlspecialchars($link); ?>
      </a>
    </p>
  </div>
</div>
