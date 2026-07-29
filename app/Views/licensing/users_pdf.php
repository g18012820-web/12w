<?php /** @var array $licenses */ ?>
<html>
<head>
<style>
table { width: 100%; border-collapse: collapse; font-family: sans-serif; font-size: 11px; }
th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
th { background: #2c3e50; color: #fff; }
</style>
</head>
<body>
<h3>OmniStock - Licenses</h3>
<table>
<tr><th>Person ID</th><th>Status</th><th>Start</th><th>Expiry</th><th>Max Devices</th><th>Device Count</th></tr>
<?php foreach ($licenses as $l): ?>
<tr>
    <td><?= esc($l->person_id) ?></td>
    <td><?= esc($l->status) ?></td>
    <td><?= esc($l->start_date) ?></td>
    <td><?= esc($l->expiry_date) ?></td>
    <td><?= esc($l->max_devices) ?></td>
    <td><?= esc($l->device_count) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
