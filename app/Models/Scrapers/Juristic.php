<?php declare(strict_types = 1);

namespace App\Models\Scrapers;

use App\Models\Database\Entity\Listing;
use App\Models\Database\EntityManager;
use App\Models\Listings;
use Nette\SmartObject;
use Wa72\HtmlPageDom\HtmlPage;

final class Juristic implements Scraper
{

	use SmartObject;

    const USER = 'juristic@pravnipozice.cz';

    const URLS = [
        'https://jobs.juristic.cz/nabidky-zamestnani/student/',
        'https://jobs.juristic.cz/nabidky-zamestnani/absolvent/',
        'https://jobs.juristic.cz/nabidky-zamestnani/pravnik/',
        'https://jobs.juristic.cz/nabidky-zamestnani/ostatni/',
    ];

	public function __construct(private EntityManager $entityManager)
	{
	}

	public function scrape(): void
	{
        foreach (self::URLS as $url) {
            $options = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ];

            $document = new HtmlPage(file_get_contents($url, false, stream_context_create($options)));

            foreach ($document->filter('td a') as $item) {
                $user = $this->entityManager->getUserRepository()->findOneByEmail(self::USER);

                if (str_starts_with($item->getAttribute('href'), '/JobDetail')) {
                    $url = 'https://jobs.juristic.cz' . preg_replace('/;jsessionid=(.*)\?/', '?', $item->getAttribute('href'));
                    $page = new HtmlPage(file_get_contents($url, false, stream_context_create($options)));
                    if (!$this->entityManager->getListingsRepository()->findOneBy(['sourceUrl' => $url])) {
                        $tds = $page->filter('td');
                        $listing = new Listing();

                        $listing->setUser($user);
                        $listing->setType(1);
                        $listing->setTitle(str_replace('TOP:', '', $page->filter('h1')->getCombinedText()));
                        $listing->setPlace(Listings::REGIONS[Listings::JURISTIC_REGIONS[$tds->getNode(13)->nodeValue]]);

                        if (!$tds->getNode(7)->nodeValue) {
                            continue;
                        }

                        $listing->setContent($tds->getNode(7)->nodeValue);
                        $listing->setSourceUrl($url);
                        $listing->setSourceName('jobs.juristic.cz');
                        $listing->setSourceEmail($tds->getNode(25)->nodeValue);
                        $listing->setSourcePhone($tds->getNode(27)->nodeValue);
                        $listing->setSourceCompany($tds->getNode(3)->nodeValue);

                        $this->entityManager->persist($listing);
                    }
                }

                $this->entityManager->flush();
            }
        }
	}

}
