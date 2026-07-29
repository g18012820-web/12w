<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->setDefaultController('Login');

$routes->get('/', 'Login::index');
$routes->get('login', 'Login::index');
$routes->post('login', 'Login::index');
$routes->post('migrate', 'Login::migrate');

$routes->add('no_access/index/(:segment)', 'No_access::index/$1');
$routes->add('no_access/index/(:segment)/(:segment)', 'No_access::index/$1/$2');

// -----------------------------------------------------------------------
// Enterprise Licensing module (additive - see spec docs)
// -----------------------------------------------------------------------
$routes->get('license/activate', 'License_activate::getIndex');
$routes->post('license/activate', 'License_activate::postActivate');

$routes->get('owner-2fa/verify', 'Owner_2fa::getVerify');
$routes->post('owner-2fa/verify', 'Owner_2fa::postVerify');

$routes->get('licensing', 'Licensing::getIndex');
$routes->get('licensing/codes', 'Licensing::getCodes');
$routes->post('licensing/codes/create', 'Licensing::postCreateCode');
$routes->post('licensing/codes/bulk', 'Licensing::postBulkCodes');
$routes->get('licensing/codes/export', 'Licensing::getExportCodes');
$routes->post('licensing/codes/(:num)/toggle', 'Licensing::postToggleCode/$1');
$routes->post('licensing/codes/(:num)/delete', 'Licensing::postDeleteCode/$1');

$routes->get('licensing/users', 'Licensing::getUsers');
$routes->get('licensing/users/export/csv', 'Licensing::getExportUsersCsv');
$routes->get('licensing/users/export/pdf', 'Licensing::getExportUsersPdf');
$routes->post('licensing/users/(:num)/status', 'Licensing::postSetStatus/$1');
$routes->post('licensing/users/(:num)/renew', 'Licensing::postRenew/$1');
$routes->post('licensing/users/(:num)/delete', 'Licensing::postDeleteLicense/$1');
$routes->post('licensing/users/(:num)/restore', 'Licensing::postRestoreLicense/$1');
$routes->post('licensing/users/(:num)/reset-password', 'Licensing::postResetPassword/$1');
$routes->post('licensing/users/(:num)/assign-code', 'Licensing::postAssignCode/$1');
$routes->post('licensing/users/(:num)/change-subscription', 'Licensing::postChangeSubscription/$1');

$routes->post('licensing/devices/(:num)/action', 'Licensing::postDeviceAction/$1');
$routes->post('licensing/devices/(:num)/rename', 'Licensing::postRenameDevice/$1');
$routes->post('licensing/users/(:num)/reset-devices', 'Licensing::postResetDevices/$1');

$routes->get('licensing/security', 'Licensing::getSecurity');
$routes->post('licensing/security/enable-2fa', 'Licensing::postEnableTotp');
$routes->post('licensing/security/confirm-2fa', 'Licensing::postConfirmTotp');
$routes->post('licensing/security/disable-2fa', 'Licensing::postDisableTotp');

$routes->get('licensing/subscriptions', 'Subscriptions::getIndex');
$routes->post('licensing/subscriptions/create', 'Subscriptions::postCreate');
$routes->post('licensing/subscriptions/(:num)/update', 'Subscriptions::postUpdate/$1');
$routes->post('licensing/subscriptions/(:num)/delete', 'Subscriptions::postDelete/$1');

$routes->get('licensing/settings', 'Settings::getIndex');
$routes->post('licensing/settings', 'Settings::postSave');

$routes->get('licensing/backup', 'Backup::getIndex');
$routes->post('licensing/backup/run', 'Backup::postRun');
$routes->get('licensing/backup/(:num)/download', 'Backup::getDownload/$1');

$routes->get('notifications', 'Notifications::getIndex');
$routes->post('notifications/(:num)/read', 'Notifications::postMarkRead/$1');
$routes->post('notifications/read-all', 'Notifications::postMarkAllRead');

$routes->group('api', static function ($routes) {
    $routes->post('license/activate', 'Api\License::postActivate');
    $routes->post('license/verify', 'Api\License::postVerify');
    $routes->post('license/renew', 'Api\License::postRenew');
    $routes->post('device/register', 'Api\License::postDeviceRegister');
    $routes->post('device/remove', 'Api\License::postDeviceRemove');
    $routes->get('subscription/status', 'Api\License::getSubscriptionStatus');
    $routes->get('license/info', 'Api\License::getLicenseInfo');

    // Versioned, future-mobile-ready surface (Android/Windows clients) -
    // wraps the same underlying models, additive only.
    $routes->group('v1', static function ($routes) {
        $routes->post('license/activate', 'Api\License::postActivate');
        $routes->post('license/verify', 'Api\License::postVerify');
        $routes->post('license/renew', 'Api\License::postRenew');
        $routes->post('device/register', 'Api\License::postDeviceRegister');
        $routes->post('device/remove', 'Api\License::postDeviceRemove');
        $routes->get('subscription/status', 'Api\License::getSubscriptionStatus');
        $routes->get('license/info', 'Api\License::getLicenseInfo');
        $routes->get('dashboard/stats', 'Api\Dashboard::getStats');
        $routes->get('notifications', 'Api\Notifications::getIndex');
    });
});


$routes->add('reports/summary_(:any)/(:any)/(:any)', 'Reports::Summary_$1/$2/$3/$4');
$routes->add('reports/summary_expenses_categories', 'Reports::date_input_only');
$routes->add('reports/summary_payments', 'Reports::date_input_only');
$routes->add('reports/summary_discounts', 'Reports::summary_discounts_input');
$routes->add('reports/summary_(:any)', 'Reports::date_input');

$routes->add('reports/graphical_(:any)/(:any)/(:any)', 'Reports::Graphical_$1/$2/$3/$4');
$routes->add('reports/graphical_summary_expenses_categories', 'Reports::date_input_only');
$routes->add('reports/graphical_summary_discounts', 'Reports::summary_discounts_input');
$routes->add('reports/graphical_(:any)', 'Reports::date_input');

$routes->add('reports/inventory_(:any)/(:any)', 'Reports::Inventory_$1/$2');
$routes->add('reports/inventory_low', 'Reports::inventory_low');
$routes->add('reports/inventory_summary', 'Reports::inventory_summary_input');
$routes->add('reports/inventory_summary/(:any)/(:any)/(:any)', 'Reports::inventory_summary/$1/$2/$3');

$routes->add('reports/detailed_(:any)/(:any)/(:any)/(:any)', 'Reports::Detailed_$1/$2/$3/$4');
$routes->add('reports/detailed_sales', 'Reports::date_input_sales');
$routes->add('reports/detailed_receivings', 'Reports::date_input_recv');

$routes->add('reports/specific_(:any)/(:any)/(:any)/(:any)', 'Reports::Specific_$1/$2/$3/$4');
$routes->add('reports/specific_customers', 'Reports::specific_customer_input');
$routes->add('reports/specific_employees', 'Reports::specific_employee_input');
$routes->add('reports/specific_discounts', 'Reports::specific_discount_input');
$routes->add('reports/specific_suppliers', 'Reports::specific_supplier_input');
