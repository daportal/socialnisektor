<?php

namespace App\Presenters;

use App\Models\Listings;
use Nette\Utils\Paginator;

final class HomepagePresenter extends BasePresenter
{

    public function renderDefault(int $page = 1, string $order = '', ?int $region = null)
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

        $this->template->top = $this->listings->getTop();
        $this->template->listings = $listings = $this->listings->getList($paginator->getLength(), $paginator->getOffset(), $region, $orderBy);
        $this->template->paginator = $paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;

        foreach ($listings as $item) {
            $this->listings->addView($item->id);
        }
    }

    public function renderDetail($slug, $id)
    {
        $this->template->listing = $this->listings->get($id);
    }

}
