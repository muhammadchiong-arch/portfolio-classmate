<?php
/**
 * The place where short confirmations appear. Put it once at the end of a page.
 * messages [text, tone, undo_html]: shown at once, for example after a redirect.
 * In JavaScript: document.dispatchEvent(new CustomEvent('toast', {detail: {text, tone, undo}}))
 */
?>
<div class="toasts" data-toasts role="status" aria-live="polite">
<?php foreach ($props['messages'] ?? [] as $message): $bad = ($message['tone'] ?? '') === 'error'; ?>
    <div class="toast<?= $bad ? ' toast--error' : '' ?>" data-toast><?= icon($bad ? 'warning-circle' : 'check-circle') ?><p><?= e($message['text']) ?></p><?= $message['undo_html'] ?? '' ?></div>
<?php endforeach ?>
    <template data-toast-template>
        <div class="toast" data-toast><span data-ok><?= icon('check-circle') ?></span><span data-error><?= icon('warning-circle') ?></span><p></p><?= component('button', ['label' => 'Undo', 'variant' => 'quiet', 'attrs' => ['data-undo' => true]]) ?></div>
    </template>
    <template data-toast-close><?= component('button', ['label' => 'Dismiss', 'icon' => 'x', 'icon_only' => true, 'variant' => 'quiet', 'attrs' => ['data-dismiss' => true]]) ?></template>
</div>
