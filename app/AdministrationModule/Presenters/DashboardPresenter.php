<?php

namespace App\AdministrationModule\Presenters;

use App\Models\Authenticator;
use App\Models\Listings;
use App\Models\ThePay;

final class DashboardPresenter extends BasePresenter
{

    use LoggedInPresenter;

    /** @var Authenticator @inject */
    public $users;

    /** @var Listings @inject */
    public $listings;

    /** @var ThePay @inject */
    public $thePay;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'dashboard';
    }

    public function renderDefault()
    {
        $this->template->users = $this->users->getList()->order('registered DESC');
    }

    public function renderTfa()
    {
        $this->template->qrcode = $this->authenticator->getQrCode();
        $this->template->active = 'tfa';
    }

    public function renderDetail(int $id)
    {
        $this->template->item = $this->users->get($id);
        $this->template->listings = $this->listings->getUserListings($id);
    }

    public function renderInvoice(int $id)
    {
        $this->template->invoice = $this->thePay->getInvoice($id);
    }

    public function handleActivate(int $listing_id)
    {
        $this->listings->promote($listing_id);

        $this->redirect('this');
    }

    public function handleVerify(int $id)
    {
        $this->users->get($id)->update(['verified' => 1]);
        $this->redirect('this');
    }

}