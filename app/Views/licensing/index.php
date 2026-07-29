<?php
/**
 * @var int $total_users
 * @var int $active_licenses
 * @var int $pending_licenses
 * @var int $suspended_licenses
 * @var int $expired_licenses
 * @var int $total_licenses
 * @var int $total_devices
 * @var int $total_codes
 * @var int $total_subscriptions
 * @var int $todays_logins
 * @var array $monthly_activity
 * @var array $expiring_soon
 * @var array $recent_events
 */
$active = 'dashboard';
echo view('licensing/_layout_top', ['active' => $active]);

$stat = static function (string $label, int $value, string $color = '') {
    echo '<div class="col-md-2 col-6"><div class="card text-center shadow-sm h-100' . ($color ? " border-{$color}" : '') . '">'
        . '<div class="card-body py-3"><div class="h3 mb-0' . ($color ? " text-{$color}" : '') . '">' . $value . '</div>'
        . '<div class="text-muted small">' . esc($label) . '</div></div></div></div>';
};
?>

<div class="row g-3 mb-4">
    <?php
    $stat(lang('License.total_users'), (int) $total_users);
    $stat(lang('License.active_licenses'), (int) $active_licenses, 'success');
    $stat(lang('License.status_pending'), (int) $pending_licenses, 'warning');
    $stat(lang('License.suspended_users'), (int) $suspended_licenses, 'secondary');
    $stat(lang('License.expired_licenses'), (int) $expired_licenses, 'danger');
    $stat(lang('License.total_devices'), (int) $total_devices);
    $stat(lang('License.activation_codes'), (int) $total_codes);
    $stat(lang('License.total_subscriptions'), (int) $total_subscriptions);
    $stat(lang('License.todays_logins'), (int) $todays_logins, 'info');
    ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header"><?= esc(lang('License.monthly_activity')) ?></div>
            <div class="card-body">
                <?php if (empty($monthly_activity)): ?>
                    <p class="text-muted mb-0">—</p>
                <?php else: ?>
                    <?php $max = max(array_map(static fn ($r) => (int) $r->total, $monthly_activity)) ?: 1; ?>
                    <svg width="100%" height="140" viewBox="0 0 <?= count($monthly_activity) * 60 ?> 140" preserveAspectRatio="xMidYMid meet">
                        <?php foreach ($monthly_activity as $i => $row):
                            $h = (int) round(((int) $row->total / $max) * 100);
                            $x = $i * 60 + 10; ?>
                            <rect x="<?= $x ?>" y="<?= 110 - $h ?>" width="30" height="<?= $h ?>" fill="#2c3e50" rx="3"></rect>
                            <text x="<?= $x + 15 ?>" y="128" font-size="10" text-anchor="middle" fill="#666"><?= esc($row->ym) ?></text>
                            <text x="<?= $x + 15 ?>" y="<?= 104 - $h ?>" font-size="10" text-anchor="middle" fill="#2c3e50"><?= (int) $row->total ?></text>
                        <?php endforeach; ?>
                    </svg>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header"><?= esc(lang('License.expiring_soon')) ?></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($expiring_soon as $l): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>#<?= (int) $l->person_id ?></span>
                        <span class="text-danger"><?= esc($l->expiry_date) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($expiring_soon)): ?>
                    <li class="list-group-item text-muted text-center">—</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><?= esc(lang('License.recent_events')) ?></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>License</th>
                    <th>Event</th>
                    <th>Description</th>
                    <th>IP</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_events as $event): ?>
                    <tr>
                        <td><?= (int) $event->license_log_id ?></td>
                        <td><?= (int) ($event->license_id ?? 0) ?: '-' ?></td>
                        <td><span class="badge bg-secondary"><?= esc($event->event) ?></span></td>
                        <td><?= esc($event->description) ?></td>
                        <td><?= esc($event->ip_address) ?></td>
                        <td><?= esc($event->created_at) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_events)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">—</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo view('licensing/_layout_bottom'); ?>
