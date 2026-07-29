<?php
/** @var array $subscriptions */
$active = 'subscriptions';
echo view('licensing/_layout_top', ['active' => $active]);
?>

<div class="card shadow-sm mb-4">
    <div class="card-header"><?= esc(lang('License.subscriptions')) ?></div>
    <div class="card-body">
        <?= form_open('licensing/subscriptions/create', ['class' => 'row g-2 align-items-end']) ?>
        <div class="col-md-2"><label class="form-label small"><?= esc(lang('License.plan_name')) ?></label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small"><?= esc(lang('License.description')) ?></label><input type="text" name="description" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="form-label small"><?= esc(lang('License.duration_days')) ?></label><input type="number" name="duration_days" value="30" class="form-control form-control-sm" required></div>
        <div class="col-md-1"><label class="form-label small"><?= esc(lang('License.max_devices')) ?></label><input type="number" name="max_devices" value="1" class="form-control form-control-sm" required></div>
        <div class="col-md-1"><label class="form-label small"><?= esc(lang('License.price')) ?></label><input type="number" step="0.01" name="price" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="form-label small"><?= esc(lang('License.grace_period')) ?></label><input type="number" name="grace_period_days" value="0" class="form-control form-control-sm"></div>
        <div class="col-md-1 form-check ms-2"><input type="checkbox" name="auto_renewal" value="1" class="form-check-input"><label class="form-check-label small"><?= esc(lang('License.auto_renewal')) ?></label></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100"><?= esc(lang('License.create_code')) ?></button></div>
        <?= form_close() ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead>
                <tr>
                    <th><?= esc(lang('License.plan_name')) ?></th>
                    <th><?= esc(lang('License.duration_days')) ?></th>
                    <th><?= esc(lang('License.max_devices')) ?></th>
                    <th><?= esc(lang('License.price')) ?></th>
                    <th><?= esc(lang('License.status')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subscriptions as $s): ?>
                    <tr>
                        <td><?= esc($s->name) ?><br><span class="text-muted small"><?= esc($s->description) ?></span></td>
                        <td><?= (int) $s->duration_days ?></td>
                        <td><?= (int) $s->max_devices ?></td>
                        <td><?= esc($s->price) ?></td>
                        <td>
                            <?= form_open("licensing/subscriptions/{$s->subscription_id}/update", ['class' => 'd-inline']) ?>
                            <input type="hidden" name="name" value="<?= esc($s->name) ?>">
                            <input type="hidden" name="duration_days" value="<?= (int) $s->duration_days ?>">
                            <input type="hidden" name="max_devices" value="<?= (int) $s->max_devices ?>">
                            <input type="checkbox" name="is_active" value="1" onchange="this.form.submit()" <?= $s->is_active ? 'checked' : '' ?>>
                            <?= form_close() ?>
                        </td>
                        <td>
                            <?= form_open("licensing/subscriptions/{$s->subscription_id}/delete", ['class' => 'd-inline']) ?>
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('?')"><?= esc(lang('License.delete')) ?></button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($subscriptions)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">—</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
