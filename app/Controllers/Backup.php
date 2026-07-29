<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Models\BackupHistory;
use Config\Database;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Backup
 *
 * Owner-only manual database backup/download, backed by mysqldump.
 * Automatic/scheduled backups (Settings > Backup > auto_backup_enabled)
 * are intended to be triggered by a `php spark` command run from cron -
 * see app/Commands/RunScheduledBackup.php.
 */
class Backup extends Owner_Controller
{
    protected BackupHistory $backupModel;
    protected Audit $audit;
    private string $backupDir = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->backupModel = model(BackupHistory::class);
        $this->audit = new Audit();

        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0750, true);
        }
    }

    public function getIndex(): string
    {
        return view('licensing/backup', [
            'backups' => $this->backupModel->orderBy('backup_history_id', 'DESC')->findAll(50),
        ]);
    }

    public function postRun(): ResponseInterface
    {
        $db = config(Database::class)->default;
        $fileName = 'ospos_backup_' . date('Ymd_His') . '.sql';
        $filePath = $this->backupDir . $fileName;

        $status = 'success';

        if (function_exists('exec')) {
            $cmd = sprintf(
                'mysqldump --user=%s --password=%s --host=%s %s > %s 2>&1',
                escapeshellarg($db['username']),
                escapeshellarg($db['password']),
                escapeshellarg($db['hostname']),
                escapeshellarg($db['database']),
                escapeshellarg($filePath)
            );
            exec($cmd, $output, $exitCode);

            if ($exitCode !== 0 || !is_file($filePath)) {
                $status = 'failed';
            }
        } else {
            // exec() disabled on this host - record a failed attempt rather than silently pretending it worked.
            $status = 'failed';
        }

        $this->backupModel->insert([
            'file_name'    => $fileName,
            'file_size'    => is_file($filePath) ? filesize($filePath) : 0,
            'type'         => 'manual',
            'status'       => $status,
            'triggered_by' => $this->owner->person_id,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log($this->owner->person_id, 'backup_run', 'backup', null, $status);

        return redirect()->to(site_url('licensing/backup'))
            ->with($status === 'success' ? 'message' : 'error', $status === 'success' ? lang('License.backup_success') : lang('License.backup_failed'));
    }

    public function getDownload(int $backup_history_id): ResponseInterface
    {
        $backup = $this->backupModel->find($backup_history_id);
        $path = $this->backupDir . ($backup->file_name ?? '');

        if ($backup === null || !is_file($path)) {
            return redirect()->to(site_url('licensing/backup'))->with('error', lang('License.backup_not_found'));
        }

        $this->audit->log($this->owner->person_id, 'backup_downloaded', 'backup', null, $backup->file_name);

        return $this->response->download($path, null);
    }
}
