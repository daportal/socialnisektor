<?php


namespace App\Presenters;


use App\Models\Listings;

final class SitemapPresenter extends BasePresenter
{

    public function renderDefault()
    {
        header("Content-type: text/xml");

        $this->template->destinations = Listings::REGIONS;
        $this->template->listings = $this->listings->getList(1000, 0, null);
    }

}