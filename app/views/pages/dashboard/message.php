<?php
$id = (int) $message['id'];
$status = $message['status'];
$here = dashboard_url('messages');
$set = static fn (string $action, string $label, string $iconName, array $form = []): string => post_form($here, ['action' => $action, 'id' => $id],
    component('button', ['label' => $label, 'icon' => $iconName, 'type' => 'submit']), $form);
$question = delete_message_question($message);
$sent = strtotime($message['created_at'] . ' UTC');
?>
<a class="back-link" href="<?= e($here) ?>"><?= icon('arrow-left') ?> Messages</a>
<div class="page-head">
    <h1><?= e($message['subject'] ?? "Message from {$message['sender_name']}") ?></h1>
    <span data-message-tag><?= message_tag($message) ?></span>
</div>
<div class="message stack">
    <p>From <strong><?= e($message['sender_name']) ?></strong><br><span class="muted"><?= e($message['sender_email']) ?></span><br>
        <time class="small muted" datetime="<?= gmdate('Y-m-d\TH:i:s\Z', $sent) ?>"><?= gmdate('j M Y, H:i', $sent) ?> UTC</time></p>
    <div class="message__body stack"><?= text_html($message['body']) ?></div>
    <div class="cluster">
        <?= component('button', ['label' => 'Reply', 'icon' => 'envelope-simple', 'variant' => 'primary', 'href' => reply_address($message)]) ?>

        <?= $status === 'unread' ? $set('read', 'Mark as read', 'envelope-open', ['data-opened' => true]) : '' ?>

        <?= $status === 'replied' ? '' : $set('replied', 'Mark as replied', 'check') ?>

        <?= $status === 'unread' ? '' : $set('unread', 'Mark as unread', 'envelope-simple') ?>

        <?= $status === 'archived' ? $set('restore', 'Move out of archive', 'arrow-counter-clockwise') : $set('archive', 'Archive', 'archive') ?>

        <?= component('button', ['label' => 'Delete message', 'icon' => 'trash', 'variant' => 'quiet', 'href' => dashboard_url('messages', ['delete' => $id]), 'attrs' => ['data-dialog-open' => 'delete-message', 'aria-haspopup' => 'dialog']]) ?>

    </div>
    <p class="small muted">Reply opens your own email app, so your answer comes from your email address. Afterwards, mark the message as replied.</p>
</div>
<?= delete_dialog('delete-message', $question['title'], $question['text'], $here, $question['fields'], $question['button']) ?>
