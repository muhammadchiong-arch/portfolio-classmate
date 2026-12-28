<?php if ($layout === 'list' && $owner['photo_public_id']): ?>
<img class="about__photo" src="<?= e(media_url($owner['photo_public_id'])) ?>" srcset="<?= e(media_srcset($owner['photo_public_id'], (int) $owner['photo_width'], (int) $owner['photo_height'])) ?>" sizes="(min-width: 48rem) 18rem, 100vw" alt="<?= e("Photo of {$owner['full_name']}") ?>" width="<?= e($owner['photo_width']) ?>" height="<?= e($owner['photo_height']) ?>" loading="lazy">
<?php endif ?>
<?php if ($owner['bio'] !== null): ?>
<div class="stack about__text"><?= text_html($owner['bio']) ?></div>
<?php endif ?>
