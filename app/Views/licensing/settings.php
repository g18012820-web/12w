<?php
/**
 * @var array $schema
 * @var array $values
 */
$active = 'settings';
echo view('licensing/_layout_top', ['active' => $active]);

$groupLabel = [
    'general'       => lang('License.general_settings'),
    'license'       => lang('License.license_settings'),
    'security'      => lang('License.security_settings'),
    'backup'        => lang('License.backup_settings'),
    'notifications' => lang('License.notification_settings'),
];
?>

<?= form_open('licensing/settings') ?>
<?php foreach ($schema as $group => $keys): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header"><?= esc($groupLabel[$group] ?? $group) ?></div>
        <div class="card-body row g-3">
            <?php foreach ($keys as $key => $default): ?>
                <div class="col-md-4">
                    <label class="form-label small"><?= esc($key) ?></label>
                    <input type="text" name="<?= esc($key) ?>" value="<?= esc($values[$key] ?? $default) ?>" class="form-control form-control-sm">
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>
<button type="submit" class="btn btn-primary"><?= esc(lang('License.save')) ?></button>
<?= form_close() ?>

<?php echo view('licensing/_layout_bottom'); ?>
