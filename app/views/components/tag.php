<?php
/** label, icon, tone (neutral, success, warning, error), mono. A toned tag needs an icon, so color is never the only signal. */
$tone = $props['tone'] ?? 'neutral';
$icon = $props['icon'] ?? ['success' => 'check-circle', 'warning' => 'warning', 'error' => 'x-circle'][$tone] ?? null;
?>
<span class="<?= classes(['tag', "tag--$tone", 'tag--mono' => !empty($props['mono'])]) ?>"><?= $icon ? icon($icon) : '' ?><span><?= e($props['label']) ?></span></span>
