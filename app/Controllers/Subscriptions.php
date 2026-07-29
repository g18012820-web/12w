<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Models\Subscription;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Subscriptions
 *
 * Owner-only CRUD for subscription plans (Trial, Monthly, Quarterly,
 * 6 Months, Annual, 2 Years, Lifetime, or any custom plan the Owner
 * defines). Pure addition - does not touch any existing module.
 */
class Subscriptions extends Owner_Controller
{
    protected Subscription $subscriptionModel;
    protected Audit $audit;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->subscriptionModel = model(Subscription::class);
        $this->audit = new Audit();
    }

    public function getIndex(): string
    {
        return view('licensing/subscriptions', [
            'subscriptions' => $this->subscriptionModel->orderBy('subscription_id', 'DESC')->findAll(),
        ]);
    }

    public function postCreate(): ResponseInterface
    {
        $rules = [
            'name'          => 'required|max_length[100]',
            'duration_days' => 'required|integer',
            'max_devices'   => 'required|integer|greater_than[0]',
            'price'         => 'permit_empty|decimal',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('licensing/subscriptions'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $permissions = (array) $this->request->getPost('permissions');

        $id = $this->subscriptionModel->insert([
            'name'              => $this->request->getPost('name'),
            'description'       => $this->request->getPost('description'),
            'duration_days'     => (int) $this->request->getPost('duration_days'),
            'max_devices'       => (int) $this->request->getPost('max_devices'),
            'auto_renewal'      => $this->request->getPost('auto_renewal') ? 1 : 0,
            'grace_period_days' => (int) $this->request->getPost('grace_period_days'),
            'permissions'       => json_encode($permissions),
            'price'             => (float) ($this->request->getPost('price') ?: 0),
            'is_active'         => 1,
        ]);

        $this->audit->log($this->owner->person_id, 'subscription_created', 'subscriptions', null, $id);

        return redirect()->to(site_url('licensing/subscriptions'))->with('message', lang('License.status_updated'));
    }

    public function postUpdate(int $subscription_id): ResponseInterface
    {
        $subscription = $this->subscriptionModel->find($subscription_id);

        if ($subscription === null) {
            return redirect()->to(site_url('licensing/subscriptions'));
        }

        $permissions = (array) $this->request->getPost('permissions');

        $this->subscriptionModel->update($subscription_id, [
            'name'              => $this->request->getPost('name') ?: $subscription->name,
            'description'       => $this->request->getPost('description'),
            'duration_days'     => (int) $this->request->getPost('duration_days'),
            'max_devices'       => (int) $this->request->getPost('max_devices'),
            'auto_renewal'      => $this->request->getPost('auto_renewal') ? 1 : 0,
            'grace_period_days' => (int) $this->request->getPost('grace_period_days'),
            'permissions'       => json_encode($permissions),
            'price'             => (float) ($this->request->getPost('price') ?: 0),
            'is_active'         => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        $this->audit->log($this->owner->person_id, 'subscription_updated', 'subscriptions', $subscription->name, $this->request->getPost('name'));

        return redirect()->to(site_url('licensing/subscriptions'))->with('message', lang('License.status_updated'));
    }

    public function postDelete(int $subscription_id): ResponseInterface
    {
        $this->subscriptionModel->delete($subscription_id);
        $this->audit->log($this->owner->person_id, 'subscription_deleted', 'subscriptions', $subscription_id, null);

        return redirect()->to(site_url('licensing/subscriptions'));
    }
}
