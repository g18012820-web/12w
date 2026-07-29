<?php

namespace App\Models;

use CodeIgniter\Model;

class BackupHistory extends Model
{
    protected $table = 'backup_history';
    protected $primaryKey = 'backup_history_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = ['file_name', 'file_size', 'type', 'status', 'triggered_by', 'created_at'];
}
