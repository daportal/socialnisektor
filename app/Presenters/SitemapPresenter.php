<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Listings;

final class SitemapPresenter extends BasePresenter
{

    public function renderDefault()
    {
        $this->getHttpResponse()->setHeader('Content-type', 'text/xml');

        $this->template->destinations = Listings::REGIONS;
        $this->template->listings = $this->entityManager->getListingsRepository()->findAll();
        $this->template->offices = $this->entityManager->getOfficeRepository()->findAll();
    }

}