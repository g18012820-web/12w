<?php
/**
 * Lightweight, self-contained chrome for the Owner-only Licensing module.
 * Deliberately independent from partial/header (which expects
 * Secure_Controller's global_view_data) since Owner_Controller uses its
 * own, stricter access model.
 *
 * @var string $active
 */
$langCode = current_language_code();
$isRtl = str_starts_with($langCode, 'ar') || str_starts_with($langCode, 'he') || str_starts_with($langCode, 'fa') || str_starts_with($langCode, 'ur');
?>
<!doctype html>
<html lang="<?= esc($langCode) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(config(\Config\Branding::class)->appName) ?> — <?= esc(lang('License.owner_dashboard')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="resources/omnistock/theme.css">
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark mb-4" style="background-color: var(--os-secondary);">
        <div class="container-fluid">
            <span class="navbar-brand d-flex align-items-center gap-2">
                <img src="<?= base_url(config(\Config\Branding::class)->logoSmall) ?>" height="28" alt="<?= esc(config(\Config\Branding::class)->appName) ?>">
                <?= esc(config(\Config\Branding::class)->appName) ?>
            </span>
            <div class="navbar-nav flex-row gap-3">
                <a class="nav-link <?= $active === 'dashboard' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing') ?>"><?= esc(lang('License.owner_dashboard')) ?></a>
                <a class="nav-link <?= $active === 'codes' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/codes') ?>"><?= esc(lang('License.activation_codes')) ?></a>
                <a class="nav-link <?= $active === 'users' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/users') ?>"><?= esc(lang('License.users_and_licenses')) ?></a>
                <a class="nav-link <?= $active === 'subscriptions' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/subscriptions') ?>"><?= esc(lang('License.subscriptions')) ?></a>
                <a class="nav-link <?= $active === 'settings' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/settings') ?>"><?= esc(lang('License.settings')) ?></a>
                <a class="nav-link <?= $active === 'backup' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/backup') ?>"><?= esc(lang('License.backup')) ?></a>
                <a class="nav-link <?= $active === 'security' ? 'text-white fw-bold' : 'text-white-50' ?>" href="<?= site_url('licensing/security') ?>"><?= esc(lang('License.security')) ?></a>
                <a class="nav-link text-white-50" href="<?= site_url('notifications') ?>"><?= esc(lang('License.notifications')) ?></a>
                <a class="nav-link text-white-50" href="<?= site_url('home') ?>">POS ⇦</a>
                <a class="nav-link text-white-50" href="<?= site_url('office/logout') ?>"><?= esc(lang('Login.logout')) ?></a>
            </div>
        </div>
    </nav>
    <div class="container-fluid px-4 pb-5">
        <?php if (session()->getFlashdata('message')): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
