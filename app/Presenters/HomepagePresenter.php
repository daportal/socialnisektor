<?php

namespace App\Presenters;

use App\Models\Database\Entity\ListingContractType;
use App\Models\Database\Entity\ListingJobType;
use App\Models\Database\Entity\ListingPlace;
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

    public function renderDefault(?string $type = null)
    {
        if (!$type) {
            $type = ListingPlace::PRAHA;
        } else {
            $type = ListingPlace::tryFromName($type);
        }

        $this->template->shown = $type;

        foreach (ListingPlace::cases() as $place) {
            $counts[$place->name] = $this->entityManager->getListingsRepository()->countByType($place);
            $listings[$place->name] = $this->entityManager->getListingsRepository()->findByType($place, null, null,true);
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

    public function actionArchive(?string $region = null, ?string $jobType = null, ?string $contractType = null, string $order = '')
    {
        if (!$region) {
            $region = ListingPlace::PRAHA;
        } else {
            $region = ListingPlace::tryFromName($region);
        }

        $count = $this->entityManager->getListingsRepository()->countByType($region, ListingJobType::tryFromName($jobType), ListingContractType::tryFromName($contractType));

        $this->paginator->setItemCount($count);

        $this->template->activeRegion = $region;
        $this->template->activeType = ListingJobType::tryFromName($jobType);
        $this->template->activeContract = ListingContractType::tryFromName($contractType);
        $this->template->paginator = $this->paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;
        $this->template->type = $region;
    }

    public function renderArchive(?string $region = null, ?string $jobType = null, ?string $contractType = null, string $order = '')
    {
        $orderBy = match ($order) {
            'insertedASC' => ['l.inserted', 'ASC'],
            'salaryDESC' => ['l.salaryTo', 'DESC'],
            'salaryASC' => ['l.salaryTo', 'ASC'],
            default => ['l.inserted', 'DESC'],
        };

        if (!$region) {
            $region = ListingPlace::PRAHA;
        } else {
            $region = ListingPlace::tryFromName($region);
        }

        $this->template->premium = $this->entityManager->getListingsRepository()->findByType($region, ListingJobType::tryFromName($jobType), ListingContractType::tryFromName($contractType), true);

        $this->template->listings = $listings = $this->entityManager->getListingsRepository()->findByType(
            $region,
            ListingJobType::tryFromName($jobType),
            ListingContractType::tryFromName($contractType),
            false,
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

        $this->template->count = $this->entityManager->getListingsRepository()->countByType($listing->getPlace());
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
