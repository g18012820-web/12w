<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\Employee;
use App\Models\Notification;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Api\Notifications
 *
 * Read-only notification inbox for a future Android app client.
 */
class Notifications extends BaseController
{
    public function getIndex(): ResponseInterface
    {
        $employee = model(Employee::class);

        if (!$employee->is_logged_in()) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $personId = (int) $employee->get_logged_in_employee_info()->person_id;
        $notificationModel = model(Notification::class);

        return $this->response->setJSON([
            'success'       => true,
            'unread_count'  => $notificationModel->unread_count($personId),
            'notifications' => $notificationModel->where('person_id', $personId)->orderBy('notification_id', 'DESC')->findAll(50),
        ]);
    }
}
