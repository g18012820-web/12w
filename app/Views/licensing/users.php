<?php
/**
 * @var array $licenses
 * @var array $subscriptions
 * @var string|null $status
 * @var string|null $q
 */
$active = 'users';
echo view('licensing/_layout_top', ['active' => $active]);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <?= form_open('licensing/users', ['method' => 'get', 'class' => 'd-flex gap-2']) ?>
    <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" placeholder="<?= esc(lang('License.search')) ?> (person_id)">
    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value=""><?= esc(lang('License.all_statuses')) ?></option>
        <?php foreach (['pending', 'active', 'expired', 'suspended', 'blocked', 'disabled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= esc(lang('License.status_' . $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('License.filter')) ?></button>
    <?= form_close() ?>
    <div class="d-flex gap-2">
        <a href="<?= site_url('licensing/users/export/csv') ?>" class="btn btn-sm btn-outline-primary"><?= esc(lang('License.export_csv')) ?></a>
        <a href="<?= site_url('licensing/users/export/pdf') ?>" class="btn btn-sm btn-outline-primary"><?= esc(lang('License.export_pdf')) ?></a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><?= esc(lang('License.users_and_licenses')) ?></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead>
                <tr>
                    <th>person_id</th>
                    <th><?= esc(lang('License.status')) ?></th>
                    <th>Expiry</th>
                    <th><?= esc(lang('License.devices')) ?></th>
                    <th style="min-width: 420px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($licenses as $license): ?>
                    <tr class="<?= $license->deleted_at ? 'table-secondary' : '' ?>">
                        <td><?= (int) $license->person_id ?></td>
                        <td>
                            <span class="badge bg-<?= $license->status === 'active' ? 'success' : 'secondary' ?>">
                                <?= esc(lang('License.status_' . $license->status)) ?>
                            </span>
                            <?php if ($license->deleted_at): ?><span class="badge bg-dark">deleted</span><?php endif; ?>
                        </td>
                        <td><?= esc($license->expiry_date ?? '—') ?></td>
                        <td>
                            <?php foreach ($license->devices as $d): ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-1">
                                    <span class="small"><?= esc($d->device_name ?: $d->device_hash) ?> · <?= esc($d->status) ?></span>
                                    <span class="d-flex gap-1">
                                        <?= form_open("licensing/devices/{$d->license_device_id}/rename", ['class' => 'd-flex gap-1']) ?>
                                        <input type="text" name="device_name" placeholder="<?= esc(lang('License.rename_device')) ?>" class="form-control form-control-sm" style="width:110px;">
                                        <button class="btn btn-sm btn-outline-secondary">✎</button>
                                        <?= form_close() ?>
                                        <?php if ($d->status === 'active'): ?>
                                            <?= form_open("licensing/devices/{$d->license_device_id}/action", ['class' => 'd-inline']) ?>
                                            <input type="hidden" name="action" value="block">
                                            <button class="btn btn-sm btn-outline-warning"><?= esc(lang('License.block_device')) ?></button>
                                            <?= form_close() ?>
                                            <?= form_open("licensing/devices/{$d->license_device_id}/action", ['class' => 'd-inline']) ?>
                                            <input type="hidden" name="action" value="remove">
                                            <button class="btn btn-sm btn-outline-danger"><?= esc(lang('License.remove_device')) ?></button>
                                            <?= form_close() ?>
                                        <?php else: ?>
                                            <?= form_open("licensing/devices/{$d->license_device_id}/action", ['class' => 'd-inline']) ?>
                                            <input type="hidden" name="action" value="allow">
                                            <button class="btn btn-sm btn-outline-success">✓</button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?= form_open("licensing/users/{$license->license_id}/reset-devices") ?>
                            <button class="btn btn-sm btn-link p-0 mt-1"><?= esc(lang('License.reset_devices')) ?></button>
                            <?= form_close() ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <?= form_open("licensing/users/{$license->license_id}/status", ['class' => 'd-inline']) ?>
                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                    <?php foreach (['active', 'suspended', 'blocked', 'disabled'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $license->status === $s ? 'selected' : '' ?>><?= esc(lang('License.status_' . $s)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= form_close() ?>

                                <?= form_open("licensing/users/{$license->license_id}/renew", ['class' => 'd-inline']) ?>
                                <input type="number" name="days" value="30" min="1" class="form-control form-control-sm d-inline-block" style="width: 60px;">
                                <button class="btn btn-sm btn-outline-primary"><?= esc(lang('License.renew')) ?></button>
                                <?= form_close() ?>

                                <?= form_open("licensing/users/{$license->license_id}/change-subscription", ['class' => 'd-inline']) ?>
                                <select name="subscription_id" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                    <option value=""><?= esc(lang('License.change_subscription')) ?></option>
                                    <?php foreach ($subscriptions as $s): ?>
                                        <option value="<?= (int) $s->subscription_id ?>" <?= (int) $license->subscription_id === (int) $s->subscription_id ? 'selected' : '' ?>><?= esc($s->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= form_close() ?>

                                <?= form_open("licensing/users/{$license->license_id}/assign-code", ['class' => 'd-inline']) ?>
                                <input type="text" name="code" placeholder="<?= esc(lang('License.assign_code')) ?>" class="form-control form-control-sm" style="width: 120px;">
                                <button class="btn btn-sm btn-outline-secondary">↵</button>
                                <?= form_close() ?>

                                <?= form_open("licensing/users/{$license->person_id}/reset-password", ['class' => 'd-inline']) ?>
                                <button class="btn btn-sm btn-outline-dark"><?= esc(lang('License.reset_password')) ?></button>
                                <?= form_close() ?>

                                <?php if ($license->deleted_at): ?>
                                    <?= form_open("licensing/users/{$license->license_id}/restore", ['class' => 'd-inline']) ?>
                                    <button class="btn btn-sm btn-outline-success"><?= esc(lang('License.restore')) ?></button>
                                    <?= form_close() ?>
                                <?php else: ?>
                                    <?= form_open("licensing/users/{$license->license_id}/delete", ['class' => 'd-inline']) ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('?')"><?= esc(lang('License.delete')) ?></button>
                                    <?= form_close() ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($licenses)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">—</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
