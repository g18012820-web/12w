<?php

namespace App\Models;

use CodeIgniter\Model;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'person_id',
        'type',
        'title',
        'message',
        'is_read',
        'created_at',
    ];

    public function push(int $person_id, string $type, string $title, string $message = ''): void
    {
        $this->insert([
            'person_id'  => $person_id,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function unread_count(int $person_id): int
    {
        return $this->where('person_id', $person_id)->where('is_read', 0)->countAllResults();
    }
}
