<?php

namespace App\Controllers;

use App\Models\Employee;
use App\Models\OwnerSetting;

/**
 * Owner_Controller
 *
 * Base class for pages that only the single Owner account may access
 * (License management, Activation codes, Device management, Owner
 * dashboard...). This is deliberately independent from the existing
 * module-grant permission system: the Owner is not "a role with a grant",
 * it is a single, fixed account, so access here is checked directly
 * against owner_settings rather than the employees_modules grant table.
 */
abstract class Owner_Controller extends BaseController
{
    protected Employee $employee;
    protected OwnerSetting $ownerSetting;
    protected object $owner;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->employee = model(Employee::class);
        $this->ownerSetting = model(OwnerSetting::class);

        if (!$this->employee->is_logged_in()) {
            header('Location:' . base_url('login'));
            exit();
        }

        $info = $this->employee->get_logged_in_employee_info();

        if (!$this->ownerSetting->is_owner((int) $info->person_id)) {
            header('Location:' . base_url('no_access/index/licensing'));
            exit();
        }

        $this->owner = $this->ownerSetting->get_owner();
    }
}
