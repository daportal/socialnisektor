<?php

namespace App\Presenters;

use App\Models\Listings;
use MailchimpMarketing\ApiClient;
use MailchimpMarketing\ApiException;
use Nette\Application\UI\Form;
use Nette\Http\SessionSection;
use Nette\Utils\ArrayHash;
use Nette\Utils\Helpers;
use Nette\Utils\Paginator;
use Nette\Utils\Strings;
use Tracy\Debugger;
use Tracy\ILogger;

final class HomepagePresenter extends BasePresenter
{

    /** @var Paginator */
    private $paginator;

    public function actionDefault(string $order = '', string $region = 'cr')
    {
        $this->paginator = new Paginator();
        $this->paginator->setItemsPerPage(10);
        $this->paginator->setItemCount($this->listings->getTotalCount(Helpers::falseToNull($region)));

        $this->template->activeRegion = array_search($region, Listings::REGIONS_TRANSFORMED);
        $this->template->paginator = $this->paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;
    }

    public function renderDefault(string $order = '', string $region = 'cr')
    {
        switch ($order) {
            case '':
                $orderBy = 'inserted DESC';
                break;
            case 'insertedASC':
                $orderBy = 'inserted ASC';
                break;
            case 'salaryDESC':
                $orderBy = 'salary_to DESC';
                break;
            case 'salaryASC':
                $orderBy = 'salary_to ASC';
                break;
        }

        $this->getSession('listings')->queue = $this->listings->getList(80, 0, $region, $orderBy);
        $this->template->listings = $listings = $this->listings->getList($this->paginator->getLength(), $this->paginator->getOffset(), $region, $orderBy);

        foreach ($listings as $item) {
            $this->listings->addView($item->id);
        }

        $this->template->toasts = $this->listings->getRandom();
    }

    public function handleLoadMore(int $page)
    {
        $this->paginator->setPage($page + 1);

        $this->redrawControl('listings');
        $this->redrawControl('loader');
    }

    public function renderDetail($slug, int $id)
    {
        $this->template->listing = $this->listings->get($id);

        $queue = $this->getSession('listings')->queue;

        if ($queue && count($queue) > 0) {
            $iterator = new \ArrayIterator($queue);

            foreach ($queue as $key => $q) {
                if ($q->id === $id) {
                    $index = $key;
                    break;
                }
            }

            if (isset($index) && $index > 0) {
                $iterator->seek($index - 1);
                $this->template->prev = $iterator->current();
            }

            $iterator->next();
            $iterator->next();
            $this->template->next = $iterator->current();
        }
    }

    public function renderPricing()
    {
        if ($this->getSession('promo')->value !== null) {
            $this->template->discounted = true;
        }

        $this->template->settings = $this->settings;
    }

    public function createComponentPromo() : Form
    {
        $form = new Form();

        $form->addText('code', 'Promo kód')
            ->setRequired('Vyplňte prosím promo kód.');

        $form->addSubmit('apply', 'Uplatnit');

        $form->onSuccess[] = [$this, 'promoSubmitted'];
        return $form;
    }

    public function promoSubmitted(Form $form, ArrayHash $values) : void
    {
        $result = $this->authenticator->checkPromo($values->code);

        if (!$result) {
            $this->flashMessage('Tento promokód neexistuje nebo již byl použit.', 'danger');
            $this->redirect('this');
        }

        $this->getSession('promo')->value = $values->code;
        $this->getSession('promo')->setExpiration('40 minutes');
        $this->redirect('this');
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
        $mailchimp = new ApiClient();
        $mailchimp->setConfig([
            'apiKey' => '92773fafdcde59ad3b6e87084d8e1748-us19',
            'server' => 'us19'
        ]);

        try {
            $response = $mailchimp->lists->addListMember('2e2d0d92fc', [
                'email_address' => $values->email,
                'status' => 'subscribed',
                'merge_fields' => [
                    'KRAJ' => $values->region == '' ? 'vse' : Strings::webalize($values->region)
                ]
            ]);
        } catch (\Exception $ex) {
            Debugger::log($ex->getMessage(), ILogger::CRITICAL);
        }

        $this->template->formSuccess = true;
        $this->redrawControl('newsletter');
    }

}
