<?php
/**
 * @var object $owner
 * @var string|null $pendingSecret
 */
$active = 'security';
echo view('licensing/_layout_top', ['active' => $active]);
?>

<div class="card shadow-sm">
    <div class="card-header"><?= esc(lang('License.two_factor_authentication')) ?></div>
    <div class="card-body">
        <?php if ($owner->totp_enabled): ?>
            <p class="text-success">✓ <?= esc(lang('License.two_factor_enabled')) ?></p>
            <?= form_open('licensing/security/disable-2fa') ?>
            <button type="submit" class="btn btn-outline-danger"><?= esc(lang('License.disable')) ?></button>
            <?= form_close() ?>
        <?php elseif ($pendingSecret): ?>
            <p><?= esc(lang('License.scan_qr_or_enter_manually')) ?></p>
            <p><code><?= esc($pendingSecret) ?></code></p>
            <?= form_open('licensing/security/confirm-2fa') ?>
            <div class="mb-3" style="max-width:200px;">
                <input type="text" name="code" class="form-control" maxlength="6" placeholder="123456" required>
            </div>
            <button type="submit" class="btn btn-primary"><?= esc(lang('License.verify')) ?></button>
            <?= form_close() ?>
        <?php else: ?>
            <?= form_open('licensing/security/enable-2fa') ?>
            <button type="submit" class="btn btn-primary"><?= esc(lang('License.enable')) ?></button>
            <?= form_close() ?>
        <?php endif; ?>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
