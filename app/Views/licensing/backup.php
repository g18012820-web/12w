<?php
/** @var array $backups */
$active = 'backup';
echo view('licensing/_layout_top', ['active' => $active]);
?>

<?= form_open('licensing/backup/run') ?>
<button type="submit" class="btn btn-primary mb-4"><?= esc(lang('License.run_backup')) ?></button>
<?= form_close() ?>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead>
                <tr>
                    <th>File</th>
                    <th>Size</th>
                    <th>Type</th>
                    <th><?= esc(lang('License.status')) ?></th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td><?= esc($b->file_name) ?></td>
                        <td><?= number_format($b->file_size / 1024, 1) ?> KB</td>
                        <td><?= esc($b->type) ?></td>
                        <td><span class="badge bg-<?= $b->status === 'success' ? 'success' : 'danger' ?>"><?= esc($b->status) ?></span></td>
                        <td><?= esc($b->created_at) ?></td>
                        <td><?php if ($b->status === 'success'): ?><a href="<?= site_url("licensing/backup/{$b->backup_history_id}/download") ?>" class="btn btn-sm btn-outline-primary"><?= esc(lang('License.download')) ?></a><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($backups)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">—</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
