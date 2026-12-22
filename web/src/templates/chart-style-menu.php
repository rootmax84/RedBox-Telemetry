<?php
// Shared by the session page and signed public links.
$chart_style_l10n = $translations[$lang] ?? $translations['en'];
$chart_style_title = escapeHtml($chart_style_l10n['chart.style.title']);
?>
<button type="button" class="chart-fill-toggle" id="chart-style-toggle"
        style="right:<?php echo (int)$chart_style_right; ?>px"
        aria-label="<?php echo $chart_style_title; ?>" title="<?php echo $chart_style_title; ?>"
        aria-expanded="false" aria-controls="chart-style-menu"></button>
<div id="chart-style-menu" class="chart-style-menu" role="group" aria-labelledby="chart-style-title" hidden>
    <div id="chart-style-title" class="chart-style-title" l10n="chart.style.title"><?php echo $chart_style_title; ?></div>
    <div class="chart-style-modes" role="group" aria-labelledby="chart-style-title">
        <?php foreach (['lines', 'fill', 'gradient'] as $mode) { ?>
        <button type="button" class="chart-style-mode" data-chart-mode="<?php echo $mode; ?>" aria-pressed="false">
            <canvas class="chart-style-preview" width="216" height="112" aria-hidden="true"></canvas>
            <span class="chart-style-mode-label" l10n="chart.style.<?php echo $mode; ?>"><?php echo escapeHtml($chart_style_l10n['chart.style.' . $mode]); ?></span>
        </button>
        <?php } ?>
    </div>
    <div id="chart-style-width-title" class="chart-style-width-title" l10n="chart.style.width"><?php echo escapeHtml($chart_style_l10n['chart.style.width']); ?></div>
    <div class="chart-style-widths" role="group" aria-labelledby="chart-style-width-title">
        <?php foreach ([1, 1.5, 2, 3] as $width) { ?>
        <button type="button" class="chart-style-width" data-chart-width="<?php echo $width; ?>" aria-pressed="false">
            <span class="chart-style-width-sample" style="--chart-preview-width:<?php echo $width; ?>px" aria-hidden="true"></span>
            <span><?php echo $width; ?> px</span>
        </button>
        <?php } ?>
    </div>
</div>
