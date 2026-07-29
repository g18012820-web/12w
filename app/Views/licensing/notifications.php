<?php
/** @var array $notifications */
$langCode = current_language_code();
$isRtl = str_starts_with($langCode, 'ar');
?>
<!doctype html>
<html lang="<?= esc($langCode) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(lang('License.notifications')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><?= esc(lang('License.notifications')) ?></h4>
            <div>
                <?= form_open('notifications/read-all', ['class' => 'd-inline']) ?>
                <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('License.mark_all_read')) ?></button>
                <?= form_close() ?>
                <a href="<?= site_url('home') ?>" class="btn btn-sm btn-outline-primary">POS ⇦</a>
            </div>
        </div>
        <div class="list-group">
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center <?= $n->is_read ? '' : 'list-group-item-warning' ?>">
                    <div>
                        <div class="fw-bold"><?= esc($n->title) ?></div>
                        <div class="small text-muted"><?= esc($n->message) ?> · <?= esc($n->created_at) ?></div>
                    </div>
                    <?php if (!$n->is_read): ?>
                        <?= form_open("notifications/{$n->notification_id}/read") ?>
                        <button class="btn btn-sm btn-outline-secondary">✓</button>
                        <?= form_close() ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (empty($notifications)): ?>
                <div class="list-group-item text-center text-muted"><?= esc(lang('License.no_notifications')) ?></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
