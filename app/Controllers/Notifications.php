<?php

namespace App\Controllers;

use App\Models\Employee;
use App\Models\Notification;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Notifications
 *
 * Per-person notification inbox. Available to every logged-in user
 * (Owner or licensed employee alike) - not gated by Owner_Controller.
 */
class Notifications extends BaseController
{
    protected Employee $employee;
    protected Notification $notificationModel;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->employee = model(Employee::class);
        $this->notificationModel = model(Notification::class);

        if (!$this->employee->is_logged_in()) {
            header('Location:' . base_url('login'));
            exit();
        }
    }

    public function getIndex(): string
    {
        $personId = (int) $this->employee->get_logged_in_employee_info()->person_id;

        return view('licensing/notifications', [
            'notifications' => $this->notificationModel->where('person_id', $personId)->orderBy('notification_id', 'DESC')->findAll(100),
        ]);
    }

    public function postMarkRead(int $notification_id): ResponseInterface
    {
        $this->notificationModel->update($notification_id, ['is_read' => 1]);

        return redirect()->to(site_url('notifications'));
    }

    public function postMarkAllRead(): ResponseInterface
    {
        $personId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $this->notificationModel->where('person_id', $personId)->set(['is_read' => 1])->update();

        return redirect()->to(site_url('notifications'));
    }
}
