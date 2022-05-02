<?php

namespace App\AdministrationModule\Presenters;

use App\Models\Authenticator;
use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\User;
use App\Models\Database\EntityManager;
use App\Models\Listings;
use App\Models\ThePay;
use Doctrine\Common\Collections\Criteria;
use Nette\Application\UI\Form;
use Nette\DI\Attributes\Inject;
use Nette\Utils\DateTime;

final class DashboardPresenter extends BasePresenter
{

    use LoggedInPresenter;

    /** @var Authenticator @inject */
    public $users;

    /** @var Listings @inject */
    public $listings;

    #[Inject]
    public EntityManager $entityManager;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'dashboard';
    }

    public function actionDefault()
    {
        $this->template->users = $this->entityManager->getUserRepository()->findBy([], ['registered' => 'desc']);
    }

    public function actionListings()
    {
        $this->template->listings = $this->entityManager->getListingsRepository()->findAll();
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
        $this->template->item = $this->entityManager->getUserRepository()->find($id);
    }

    public function renderInvoice(int $id)
    {
        $this->template->invoice = $this->thePay->getInvoice($id);
    }

    public function handleActivate(int $listing_id)
    {
        /** @var Listing $listing */
        $listing = $this->entityManager->getRepository(Listing::class)->find($listing_id);

        $expiration = new DateTime();
        $expiration->add(new \DateInterval('P30D'));

        $listing->setPromoted($expiration);
        $this->entityManager->flush();

        $this->redirect('this');
    }

    public function handleVerify(int $id)
    {
        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($id);
        $user->setVerified(true);

        $this->entityManager->flush();

        $this->redirect('this');
    }

    public function handleChangeType(): void
    {
        $id = $this->getRequest()->getPost('id');
        $type = $this->getRequest()->getPost('type');

        /** @var Listing $listing */
        $listing = $this->entityManager->getListingsRepository()->find($id);
        $listing->setType($type);

        $this->entityManager->flush();

        $this->sendJson([]);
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
        $this->template->users = $this->entityManager->getUserRepository()->findByEmail($values->term);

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
        $this->template->listings = $this->entityManager->getListingsRepository()->findAll();

        $this->redrawControl('results');
    }

}