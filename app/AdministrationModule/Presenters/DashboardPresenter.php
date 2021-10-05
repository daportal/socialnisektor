<?php

namespace App\AdministrationModule\Presenters;

use App\Models\Authenticator;
use App\Models\Listings;
use App\Models\ThePay;
use Nette\Application\UI\Form;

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

    public function actionDefault()
    {
        $this->template->users = $this->users->getList()->order('registered DESC');
    }

    public function actionListings()
    {
        $this->template->listings = $this->listings->getAll(false, false);
    }

    public function renderListings()
    {
        $this->template->active = 'listings';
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

    protected function createComponentSearch() : Form
    {
        $form = new Form();

        $form->addText('term');

        $form->addSubmit('search');

        $form->onSuccess[] = [$this, 'searchSubmitted'];
        return $form;
    }

    public function searchSubmitted(Form $form, $values) : void
    {
        $this->template->users = $this->users->getList()->where('email LIKE ?', "%{$values->term}%")->order('registered DESC');

        $this->redrawControl('results');
    }

    protected function createComponentFilters() : Form
    {
        $form = new Form();

        $form->addCheckbox('promoted');
        $form->addCheckbox('scraped');

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'filtersSubmitted'];
        return $form;
    }

    public function filtersSubmitted(Form $form, $values) : void
    {
        $this->template->listings = $this->listings->getAll($values->promoted, $values->scraped);

        $this->redrawControl('results');
    }

}