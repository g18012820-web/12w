<?php
/**
 * @var object|null $license
 * @var string|null $status
 */

use Config\OSPOS;

$config = config(OSPOS::class)->settings;
$langCode = current_language_code();
$isRtl = str_starts_with($langCode, 'ar') || str_starts_with($langCode, 'he') || str_starts_with($langCode, 'fa') || str_starts_with($langCode, 'ur');
?>
<!doctype html>
<html lang="<?= esc($langCode) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(config(\Config\Branding::class)->appName) ?> — <?= esc(lang('License.activate_software')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="resources/omnistock/theme.css">
    <?php if ($isRtl): ?>
        <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css" media="print" onload="this.media='all'">
        <style>body { text-align: right; }</style>
    <?php endif; ?>
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .license-card { max-width: 460px; width: 100%; }
    </style>
</head>

<body class="bg-secondary-subtle">
    <div class="license-card card shadow p-4 m-3">
        <div class="card-body">
            <div class="text-center mb-3">
                <img src="<?= base_url(config(\Config\Branding::class)->logoSmall) ?>" height="48" alt="<?= esc(config(\Config\Branding::class)->appName) ?>">
            </div>
            <h3 class="text-center mb-3"><?= esc(lang('License.activate_software')) ?></h3>

            <?php if ($status !== null): ?>
                <div class="alert alert-warning text-center">
                    <?php
                    $message = match ($status) {
                        'expired'   => lang('License.license_expired_message'),
                        'suspended' => lang('License.license_suspended_message'),
                        'blocked'   => lang('License.license_blocked_message'),
                        default     => lang('License.activation_required'),
                    };
                    echo esc($message);
                    ?>
                </div>
            <?php else: ?>
                <p class="text-center text-muted"><?= esc(lang('License.activation_required')) ?></p>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <?= form_open('license/activate') ?>
            <div class="mb-3">
                <label for="activation_code" class="form-label"><?= esc(lang('License.activation_code')) ?></label>
                <input type="text" class="form-control text-center" id="activation_code" name="activation_code"
                       placeholder="OSPOS-XXXX-XXXX-XXXX" autofocus required>
            </div>
            <button type="submit" class="btn btn-primary w-100"><?= esc(lang('License.activate')) ?></button>
            <?= form_close() ?>

            <div class="text-center mt-3">
                <a href="<?= site_url('office/logout') ?>" class="text-muted small"><?= esc(lang('Login.logout')) ?></a>
            </div>
        </div>
    </div>
</body>

</html>
