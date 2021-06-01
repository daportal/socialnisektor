<?php


namespace App\Presenters;


use App\Models\Listings;

final class SitemapPresenter extends BasePresenter
{

    public function renderDefault()
    {
        $this->getHttpResponse()->setHeader('Content-type', 'text/xml');

        $this->template->destinations = Listings::REGIONS;
        $this->template->listings = $this->listings->getList(1000, 0, 'cr');
        $this->template->offices = $this->listings->getOffices();
    }

}