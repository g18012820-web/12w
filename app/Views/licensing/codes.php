<?php
/**
 * @var array $codes
 * @var array $subscriptions
 * @var string|null $q
 */
$active = 'codes';
echo view('licensing/_layout_top', ['active' => $active]);
?>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><?= esc(lang('License.create_code')) ?></div>
            <div class="card-body">
                <?= form_open('licensing/codes/create', ['class' => 'row g-2 align-items-end']) ?>
                <div class="col-6">
                    <label class="form-label small"><?= esc(lang('License.subscription')) ?></label>
                    <select name="subscription_id" class="form-select form-select-sm">
                        <option value="">—</option>
                        <?php foreach ($subscriptions as $s): ?>
                            <option value="<?= (int) $s->subscription_id ?>"><?= esc($s->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.max_uses')) ?></label><input type="number" min="1" value="1" name="max_uses" class="form-control form-control-sm" required></div>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.max_devices')) ?></label><input type="number" min="1" value="1" name="max_devices" class="form-control form-control-sm" required></div>
                <div class="col-4"><label class="form-label small"><?= esc(lang('License.duration_days')) ?></label><input type="number" min="0" value="365" name="duration_days" class="form-control form-control-sm" required></div>
                <div class="col-4"><label class="form-label small"><?= esc(lang('License.expires_at')) ?></label><input type="date" name="expires_at" class="form-control form-control-sm"></div>
                <div class="col-4"><button type="submit" class="btn btn-primary btn-sm w-100"><?= esc(lang('License.create_code')) ?></button></div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><?= esc(lang('License.generate_bulk')) ?></div>
            <div class="card-body">
                <?= form_open('licensing/codes/bulk', ['class' => 'row g-2 align-items-end']) ?>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.bulk_count')) ?></label><input type="number" min="1" max="500" value="10" name="count" class="form-control form-control-sm" required></div>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.max_uses')) ?></label><input type="number" min="1" value="1" name="max_uses" class="form-control form-control-sm" required></div>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.max_devices')) ?></label><input type="number" min="1" value="1" name="max_devices" class="form-control form-control-sm" required></div>
                <div class="col-3"><label class="form-label small"><?= esc(lang('License.duration_days')) ?></label><input type="number" min="0" value="365" name="duration_days" class="form-control form-control-sm" required></div>
                <div class="col-8">
                    <select name="subscription_id" class="form-select form-select-sm">
                        <option value="">—</option>
                        <?php foreach ($subscriptions as $s): ?>
                            <option value="<?= (int) $s->subscription_id ?>"><?= esc($s->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-4"><button type="submit" class="btn btn-outline-primary btn-sm w-100"><?= esc(lang('License.generate_bulk')) ?></button></div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= esc(lang('License.activation_codes')) ?></span>
        <div class="d-flex gap-2">
            <?= form_open('licensing/codes', ['method' => 'get', 'class' => 'd-flex gap-1']) ?>
            <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" placeholder="<?= esc(lang('License.search')) ?>">
            <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('License.search')) ?></button>
            <?= form_close() ?>
            <a href="<?= site_url('licensing/codes/export') ?>" class="btn btn-sm btn-outline-primary"><?= esc(lang('License.export_csv')) ?></a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead>
                <tr>
                    <th><?= esc(lang('License.code')) ?></th>
                    <th><?= esc(lang('License.max_uses')) ?></th>
                    <th><?= esc(lang('License.max_devices')) ?></th>
                    <th><?= esc(lang('License.duration_days')) ?></th>
                    <th><?= esc(lang('License.status')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($codes as $c): ?>
                    <tr>
                        <td><code><?= esc($c->code) ?></code><?php if ($c->batch_id): ?><br><span class="badge bg-light text-dark">batch</span><?php endif; ?></td>
                        <td><?= (int) $c->use_count ?> / <?= (int) $c->max_uses ?></td>
                        <td><?= (int) $c->max_devices ?></td>
                        <td><?= (int) $c->duration_days ?></td>
                        <td>
                            <?php if ($c->is_active): ?>
                                <span class="badge bg-success"><?= esc(lang('License.status_active')) ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= esc(lang('License.status_disabled')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?= form_open("licensing/codes/{$c->activation_code_id}/toggle", ['class' => 'd-inline']) ?>
                            <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('License.toggle')) ?></button>
                            <?= form_close() ?>
                            <?= form_open("licensing/codes/{$c->activation_code_id}/delete", ['class' => 'd-inline']) ?>
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('?')"><?= esc(lang('License.delete')) ?></button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($codes)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">—</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
