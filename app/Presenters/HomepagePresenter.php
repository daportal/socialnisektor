<?php

namespace App\Presenters;

use App\Models\Listings;
use Nette\Utils\Helpers;
use Nette\Utils\Paginator;
use Nette\Utils\Strings;

final class HomepagePresenter extends BasePresenter
{

    public function renderDefault(int $page = 1, string $order = '', ?string $region = null)
    {
        $paginator = new Paginator();
        $paginator->setItemsPerPage(10);
        $paginator->setPage($page);
        $paginator->setItemCount($this->listings->getTotalCount());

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

        $transformed = array_map(function ($item) {
            return Strings::webalize($item);
        }, Listings::REGIONS);

        $this->template->activeRegion = $activeRegion = array_search($region, $transformed);

        $this->getSession('listings')->queue = $this->listings->getList(80, 0, Helpers::falseToNull($activeRegion), $orderBy);

        $this->template->listings = $listings = $this->listings->getList($paginator->getLength(), $paginator->getOffset(), Helpers::falseToNull($activeRegion), $orderBy);
        $this->template->paginator = $paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;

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

}
