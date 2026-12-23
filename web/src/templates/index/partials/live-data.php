<aside id="stream-panel" class="stream-panel" hidden aria-label="<?php echo escapeHtml($translations[$lang]['stream']); ?>">
  <p class="divided stream-bottom-heading">
    <span class="tlue" l10n="stream"><?= l10n_text('stream') ?></span>
    <span class="divider" aria-hidden="true"></span>
  </p>
  <div id="data" tabindex="0" role="region" aria-label="<?php echo escapeHtml($translations[$lang]['stream']); ?>">
    <table class="table live-data">
      <thead><tr><th l10n="stream.name"><?= l10n_text('stream.name') ?></th><th l10n="stream.val"><?= l10n_text('stream.val') ?></th><th l10n="stream.unit"><?= l10n_text('stream.unit') ?></th></tr></thead>
      <tbody id="stream"></tbody>
    </table>
  </div>
</aside>
