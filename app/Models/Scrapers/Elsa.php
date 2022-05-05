<?php

declare(strict_types=1);

namespace App\Models\Scrapers;

use App\Models\Database\Entity\Listing;
use App\Models\Database\EntityManager;
use GuzzleHttp\Client;
use Nette\SmartObject;
use Nette\Utils\Json;

final class Elsa implements Scraper
{

    use SmartObject;

    const USER = 'elsa@pravnipozice.cz';

    const TYPES = [
        'assistant' => 1,
        'trainee' => 2,
        'administrative' => 0,
        'other' => 0,
        'lawyer2' => 1,
        'lawyer' => 2,
    ];

    const PLACES = [
        'praha_1' => 'Hlavní město Praha',
        'praha_2' => 'Hlavní město Praha',
        'praha_3' => 'Hlavní město Praha',
        'praha_4' => 'Hlavní město Praha',
        'praha_5' => 'Hlavní město Praha',
        'praha_6' => 'Hlavní město Praha',
        'praha_7' => 'Hlavní město Praha',
        'praha_8' => 'Hlavní město Praha',
        'praha' => 'Hlavní město Praha',
        'ustiNadLabem' => 'Ústecký kraj',
        'liberec' => 'Liberecký kraj',
        'plzen' => 'Plzeňský kraj',
        'other' => 'Středočeský kraj',
        'ceskeBudejovice' => 'Jihočeský kraj',
        'hradecKralove' => 'Královehradecký kraj',
        'pardubice' => 'Pardubický kraj',
        'ostrava' => 'Moravskoslezský kraj',
        'olomouc' => 'Olomoucký kraj',
        'brno' => 'Jihomoravský kraj',
    ];

    private Client $client;

    public function __construct(private EntityManager $entityManager)
    {
        $this->client = new Client([
            'base_uri' => 'https://career.elsa.cz/api/v1/'
        ]);
    }

    public function scrape(): void
    {
        $page = 1;

        $user = $this->entityManager->getUserRepository()->findOneByEmail(self::USER);

        do {
            $response = $this->client->get('offers', [
                'query' => [
                    'page' => $page,
                    'perPage' => 50,
                    'filter' => '{"time":{"interval":[8,80]}}'
                ]
            ]);

            $json = Json::decode((string)$response->getBody());

            foreach ($json->data as $item) {
                $url = 'https://career.elsa.cz/nabidky-prace/' . $item->slug;

                if (!$this->entityManager->getListingsRepository()->findOneBy(['sourceUrl' => $url])) {
                    $listing = new Listing();
                    $listing->setType(self::TYPES[$item->offerType]);
                    $listing->setTitle($item->name);
                    $listing->setContent($item->description);

                    echo $item->destination . "\n";

                    $listing->setPlace(self::PLACES[$item->destination]);

                    if ($item->reward > 0) {
                        $listing->setHourly(true);
                        $listing->setSalaryFrom($item->reward);
                        $listing->setSalaryTo($item->reward);
                    }

                    $listing->setScraped(new \DateTime());
                    $listing->setSourceName('career.elsa.cz');
                    $listing->setSourceUrl($url);
                    $listing->setSourceCompany($item->companyName);
                    $listing->setSourceEmail($item->email);
                    $listing->setSourcePhone($item->phone);
                    $listing->setUser($user);
                    $this->entityManager->persist($listing);
                }
            }

            $this->entityManager->flush();

            $page++;
        } while ($json->meta->lastPage >= $page);
    }

}