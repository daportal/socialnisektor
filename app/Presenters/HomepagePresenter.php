<?php

namespace App\Presenters;

use App\Models\Listings;
use App\Models\Mailchimp;
use Nette\Application;
use Nette\Application\UI\Form;
use Nette\Utils\DateTime;
use Nette\Utils\Helpers;
use Nette\Utils\Paginator;

final class HomepagePresenter extends BasePresenter
{

    /** @var Paginator */
    private Paginator $paginator;

    /** @var Mailchimp @inject */
    public Mailchimp $mailchimp;

    public function startup()
    {
        parent::startup();

        $page = $this->getSession('paginator')->page;

        if ($page == null) {
            $this->getSession('paginator')->setExpiration('15 minutes');
        }

        $this->paginator = new Paginator();
        $this->paginator->setItemsPerPage(15);
        $this->paginator->setPage($page ?? 1);
    }

    public function shutdown(Application\Response $response)
    {
        parent::shutdown($response);

        $this->getSession('paginator')->page = $this->paginator->getPage();
    }

    public function renderDotaznik()
    {
        $this->template->active = 'dotaznik';
    }

    public function renderDefault(int $type = 1)
    {
        $this->template->types = Listings::TYPES;
        $this->template->shown = $type;

        foreach (Listings::TYPES as $key => $type) {
            if ($key === '') $key = null;
            $counts[$key] = $this->entityManager->getListingsRepository()->countByType($key);
            $listings[$key] = $this->entityManager->getListingsRepository()->findByType($key, true);
        }

        $this->paginator->setPage(1);

        $this->template->listings = $listings;
        $this->template->counts = $counts;

        foreach ($listings as $items) {
            foreach ($items as $item) {
                $this->listings->addView($item->getId());
            }
        }

        $this->template->active = 'listings';
    }

    public function actionArchive(int $type, string $typeLabel = '', string $order = '', string $region = 'cr')
    {
        if ($region === 'cr') {
            $count = $this->entityManager->getListingsRepository()->countByType($type);
        } else {
            $count = $this->entityManager->getListingsRepository()->countByType($type, Helpers::falseToNull($region));
        }

        $this->paginator->setItemCount($count);

        $this->template->activeRegion = array_search($region, Listings::REGIONS);
        $this->template->paginator = $this->paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;
        $this->template->type = $type;
        $this->template->typeLabel = $typeLabel;
    }

    public function renderArchive(int $type, string $typeLabel = '', string $order = '', string $region = 'cr')
    {
        $orderBy = match ($order) {
            'insertedASC' => ['l.inserted', 'ASC'],
            'salaryDESC' => ['l.salaryTo', 'DESC'],
            'salaryASC' => ['l.salaryTo', 'ASC'],
            default => ['l.inserted', 'DESC'],
        };

        if ($region === 'cr') {
            $region = null;
        }

        $this->template->premium = $this->entityManager->getListingsRepository()->findByType($type, true, Helpers::falseToNull($region));

        $this->template->listings = $listings = $this->entityManager->getListingsRepository()->findByType(
            $type,
            false,
            Helpers::falseToNull($region),
            $orderBy[0],
            $orderBy[1],
            $this->paginator->getItemsPerPage(),
            $this->paginator->getOffset()
        );

        foreach ($listings as $item) {
            $this->listings->addView($item->getId());
        }

        $this->template->active = 'listings';
    }

    public function handleLoadMore(int $page): void
    {
        $this->paginator->setPage($page + 1);

        $this->redrawControl('listings');
        $this->redrawControl('loader');
    }

    public function handleReset(): void
    {
        $this->paginator->setPage(1);
        $this->redirect('this');
    }

    public function renderDetail(?string $slug, int $id)
    {
        $this->template->listing = $listing = $this->entityManager->getListingsRepository()->find($id);

        if (!$listing) {
            $this->error();
        }

        $this->template->count = $this->entityManager->getListingsRepository()->countByType($listing->getType());
        $this->template->expired = (new DateTime())->sub(new \DateInterval('P3M'));
    }

    public function renderPricing()
    {
        if ($this->getSession('promo')->value !== null) {
            $this->template->discounted = true;
        }

        $this->template->settings = $this->settings;
        $this->template->active = 'about';
    }

    public function handleLoadToast(): void
    {
        $listing = $this->listings->getRandom(1);

        if ($listing) {
            $this->sendJson([
                'minutes_ago' => rand(2, 59),
                'title' => $listing[0]->title,
                'id' => $listing[0]->id
            ]);
        }

        $this->sendJson([]);
    }

    protected function createComponentUnlockForm(): Form
    {
        $form = new Form();

        $form->addText('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Váš email')
            ->setRequired('Musíte vyplnít Váš email.')
            ->addRule(Form::EMAIL, 'Musíte vyplnit platnou emailovou adresu.');

        $form->addSubmit('save');

        $form->onSuccess[] = [$this, 'unlockSubmitted'];
        return $form;
    }

    public function unlockSubmitted(Form $form, $values): void
    {
        $this->mailchimp->addContact($values->email);

        $this->template->formSuccess = true;
        $this->redrawControl('contact');
    }

    protected function createComponentNewsletterForm() : Form
    {
        $form = new Form();

        $form->addHidden('region');

        $form->addText('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Váš email')
            ->setRequired('Musíte vyplnít Váš email.')
            ->addRule(Form::EMAIL, 'Musíte vyplnit platnou emailovou adresu.');

        $form->addSubmit('save');

        $form->onSuccess[] = [$this, 'newsletterSubmitted'];
        return $form;
    }

    public function newsletterSubmitted(Form $form, $values) : void
    {
        $this->mailchimp->addContact($values->email, $values->region);

        $this->template->formSuccess = true;
        $this->redrawControl('newsletter');
    }

}
