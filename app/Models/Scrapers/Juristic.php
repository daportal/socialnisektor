<?php declare(strict_types = 1);

namespace App\Models\Scrapers;

use App\Models\Database\Entity\Listing;
use App\Models\Database\EntityManager;
use App\Models\Listings;
use GuzzleHttp\Client;
use Nette\Http\Url;
use Nette\SmartObject;
use Nette\Utils\Strings;
use Tracy\Debugger;
use Wa72\HtmlPageDom\HtmlPage;

final class Juristic implements Scraper
{

    use SmartObject;

    const USER = 'juristic@pravnipozice.cz';

    const URLS = ['https://jobs.juristic.cz/nabidky-zamestnani/student/', 'https://jobs.juristic.cz/nabidky-zamestnani/absolvent/', 'https://jobs.juristic.cz/nabidky-zamestnani/pravnik/', 'https://jobs.juristic.cz/nabidky-zamestnani/ostatni/',];

    private Client $client;

    public function __construct(private EntityManager $entityManager)
    {
        $this->client = new Client();
    }

    public function scrape(): void
    {
        foreach (self::URLS as $url) {
            $response = $this->client->get($url);
            $document = new HtmlPage((string)$response->getBody());
            foreach ($document->filter('td a') as $item) {
                $user = $this->entityManager->getUserRepository()->findOneByEmail(self::USER);
                if (str_starts_with($item->getAttribute('href'), '/JobDetail')) {
                    $url = 'https://jobs.juristic.cz' . preg_replace('/;jsessionid=(.*)\?/', '?', $item->getAttribute('href'));
                    $subresponse = $this->client->get($url);
                    $page = new HtmlPage((string)$subresponse->getBody());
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

                        $listing->setContent(htmlspecialchars(Strings::normalize($tds->getNode(7)->nodeValue)));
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

	public function extract(Url $url): array
	{
        $response = $this->client->get($url->getAbsoluteUrl());

		$page = new HtmlPage((string)$response->getBody());

        Debugger::barDump($page);

		$tds = $page->filter('td');

		return [
			'company' =>  Strings::trim($tds->getNode(3)?->nodeValue),
			'jobtitle' =>  Strings::trim($tds->getNode(1)?->nodeValue),
			'place' => Listings::REGIONS[Listings::JURISTIC_REGIONS[$tds->getNode(13)?->nodeValue]] ?? 'Hlavní město Praha',
			'email' =>  Strings::trim($tds->getNode(25)?->nodeValue),
			'contact' =>  Strings::trim($tds->getNode(23)?->nodeValue),
			'phone' =>  Strings::trim($tds->getNode(27)?->nodeValue),
			'title' => Strings::trim($page->filter('h1')->getCombinedText()),
			'content' => $tds->getNode(7)?->nodeValue,
		];
	}

}
