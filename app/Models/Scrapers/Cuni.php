<?php

declare(strict_types=1);

namespace App\Models\Scrapers;

use App\Models\Database\Entity\Listing;
use App\Models\Database\EntityManager;
use Wa72\HtmlPageDom\HtmlPage;

final class Cuni implements Scraper
{

    const USER = 'cuni@pravnipozice.cz';

    const URL = 'https://www.prf.cuni.cz/jobs';

    public function __construct(private EntityManager $entityManager)
    {

    }

    public function scrape(): void
    {
        $user = $this->entityManager->getUserRepository()->findOneByEmail(self::USER);

        $document = new HtmlPage(file_get_contents(self::URL));

        foreach ($document->filter('.views-row a') as $item) {
            $url = 'https://www.prf.cuni.cz/' . $item->getAttribute('href');
            $page = new HtmlPage(file_get_contents($url));

            if (!$this->entityManager->getListingsRepository()->findOneBy(['sourceUrl' => $url])) {
                $listing = new Listing();
                $listing->setUser($user);
                $listing->setType(1);
                $listing->setPlace('Hlavní město Praha');

                $listing->setTitle($page->filter('h1.section-title')->getCombinedText());
                $listing->setContent($page->filter('div.wrapper--popis-pracovni-pozice')->getInnerHtml());

                $listing->setSourceName('prf.cuni.cz');
                $listing->setSourceUrl($url);
                $listing->setSourceEmail($page->filter('dd.email')->getCombinedText());
                $listing->setSourceCompany($page->filter('dd.spolecnost')->getCombinedText());

                $this->entityManager->persist($listing);
            }
        }

        $this->entityManager->flush();
    }

}