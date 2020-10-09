<?php

namespace App\Presenters;

use App\Models\Listings;
use Nette\Application\UI\Form;
use Nette\Utils\ArrayHash;
use Nette\Utils\Helpers;
use Nette\Utils\Paginator;

final class HomepagePresenter extends BasePresenter
{

    public function renderDefault(int $page = 1, string $order = '', ?string $region = null)
    {
        $this->template->activeRegion = array_search($region, Listings::REGIONS_TRANSFORMED);

        $paginator = new Paginator();
        $paginator->setItemsPerPage(10);
        $paginator->setPage($page);
        $paginator->setItemCount($this->listings->getTotalCount(Helpers::falseToNull($region)));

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

        $this->getSession('listings')->queue = $this->listings->getList(80, 0, Helpers::falseToNull($region), $orderBy);

        $this->template->listings = $listings = $this->listings->getList($paginator->getLength(), $paginator->getOffset(), Helpers::falseToNull($region), $orderBy);
        $this->template->paginator = $paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;

        $this->template->toasts = $this->listings->getRandom();

        foreach ($listings as $item) {
            $this->listings->addView($item->id);
        }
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

}
