<?php
$details = array_filter([
    'Email' => $owner['email'] === null ? null : ['envelope-simple', $owner['email'], 'mailto:' . $owner['email']],
    'Phone' => $owner['phone'] === null ? null : ['phone', $owner['phone'], 'tel:' . preg_replace('/[^0-9+]/', '', $owner['phone'])],
    'Location' => $owner['location'] === null ? null : ['map-pin', $owner['location'], null],
]);
$field = static fn (string $name, string $label, array $more = []): string => component('text-field', ['name' => $name, 'id' => "contact-$name", 'label' => $label, 'value' => $values[$name] ?? null, 'error' => $errors[$name] ?? null, 'disabled' => $preview] + $more);
?>
<div class="contact">
<?php if ($details || $socials): ?>
    <div class="contact__details">
<?php if ($details): ?>
        <ul class="contact__list">
<?php foreach ($details as $label => [$iconName, $text, $address]): ?>
            <li><?= icon($iconName) ?><span class="sr-only"><?= $label ?>: </span><?php if ($address): ?><a href="<?= e($address) ?>"><?= e($text) ?></a><?php else: ?><span><?= e($text) ?></span><?php endif ?></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
<?php if ($socials): ?>
        <ul class="contact__list">
<?php foreach ($socials as $row): [$platform, $iconName] = SOCIAL_PLATFORMS[$row['platform']]; ?>
            <li><?= icon($iconName) ?><a href="<?= e($row['url']) ?>" rel="noopener" target="_blank"><?= e($row['label'] ?? $platform) ?><span class="sr-only"> (opens in a new tab)</span></a></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
    </div>
<?php endif ?>
    <div class="contact__form">
<?php if ($sent): ?>
        <div data-focus tabindex="-1"><?= component('alert', ['tone' => 'success', 'title' => 'Message sent', 'text' => "{$owner['full_name']} can read it now, and can answer you by email."]) ?></div>
<?php else: ?>
        <form class="form" method="post" action="<?= e($link('contact') . '#contact') ?>" data-form>
            <?= $preview ? '' : csrf_field() ?>

            <?= error_summary($errors, ['name' => 'Your name', 'email' => 'Your email', 'subject' => 'Subject', 'message' => 'Message'], 'contact-') ?>

            <div class="form__pair">
                <?= $field('name', 'Your name', ['autocomplete' => 'name']) ?>

                <?= $field('email', 'Your email', ['type' => 'email', 'autocomplete' => 'email']) ?>

            </div>
            <?= $field('subject', 'Subject', ['optional' => true]) ?>

            <?= component('textarea', ['name' => 'message', 'id' => 'contact-message', 'label' => 'Message', 'value' => $values['message'] ?? null, 'error' => $errors['message'] ?? null, 'max' => MESSAGE_MAX, 'rows' => 6, 'disabled' => $preview]) ?>

            <div class="form__trap" aria-hidden="true"><label for="contact-leave">Leave this empty</label><input id="contact-leave" name="leave_empty" type="text" tabindex="-1" autocomplete="off"></div>
            <p class="small muted"><?php if ($preview): ?>The form is off in this preview. Visitors can use it once your portfolio is published.<?php else: ?>Your name, email, and message are stored on this site and sent to <?= e($owner['full_name']) ?>. <a href="<?= e(url('privacy')) ?>">Privacy</a><?php endif ?></p>
            <?= component('button', ['label' => 'Send message', 'variant' => 'primary', 'type' => 'submit', 'disabled' => $preview]) ?>

        </form>
<?php endif ?>
    </div>
</div>
