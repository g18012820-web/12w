<?php
$langCode = current_language_code();
$isRtl = str_starts_with($langCode, 'ar');
?>
<!doctype html>
<html lang="<?= esc($langCode) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(lang('License.two_factor_title')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
</head>
<body class="bg-secondary-subtle d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="card shadow p-4" style="max-width:400px;width:100%;">
        <h4 class="text-center mb-3"><?= esc(lang('License.two_factor_title')) ?></h4>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?= form_open('owner-2fa/verify') ?>
        <div class="mb-3">
            <input type="text" name="code" class="form-control text-center" maxlength="6" autofocus required>
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= esc(lang('License.verify')) ?></button>
        <?= form_close() ?>
    </div>
</body>
</html>
