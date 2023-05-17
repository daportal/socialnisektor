<?php

namespace App\Commands;

use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\ListingContractType;
use App\Models\Database\Entity\ListingEducation;
use App\Models\Database\Entity\ListingPlace;
use App\Models\Database\EntityManager;
use App\Models\GoogleMaps;
use Nette\Database\Explorer;
use Nette\Utils\Json;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class ProcessUpcr extends Command
{


    protected static $defaultName = 'process:upcr';

    public function __construct(private readonly EntityManager $entityManager, private readonly GoogleMaps $googleMaps)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('process:upcr')
            ->setDescription('Converts info fields to users table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $data = Json::decode(file_get_contents(__DIR__ . '/../../bin/data.json'));

        $user = $this->entityManager->getUserRepository()->findOneByEmail('drahosfilip@gmail.com');

        foreach ($data as $record) {
            $listing = new Listing();

            $listing->setSourceUrl($record->url);
            $listing->setSourceName('upcr.cz');
            $listing->setUser($user);

            foreach ($record->data as $item) {
                switch ($item->label) {
                    case "Pracovní pozice:":
                        $listing->setTitle($item->value);
                        break;
                    case "Text nabídky:":
                        $listing->setContent(nl2br($item->value));
                        break;
                    case "Zaměstnavatel:":
                        $listing->setSourceCompany($item->value);
                        break;
                    case "Požadované vzdělání:":
                        if ($item->value === 'Minimálně Středoškolské - maturita') {
                            $listing->setEducation(ListingEducation::STREDOSKOLSKE);
                        } elseif ($item->value === 'Minimálně Vysokoškolské - magisterské') {
                            $listing->setEducation(ListingEducation::VYSOKOSKOLSKE);
                        } else {
                            $listing->setEducation(ListingEducation::NEZALEZI);
                        }
                        break;
                    case "Úvazek:":
                        if ($item->value === 'Plný úvazek') {
                            $listing->setContractType(ListingContractType::PLNY);
                        } elseif ($item->value === 'Částečný úvazek') {
                            $listing->setContractType(ListingContractType::CASTECNY);
                        }
                        break;
                    case "Místo práce:":
                        $place = $this->googleMaps->findPlace($item->value, '', '', '', '');

                        if ($place[0]->place_id) {
                            $detail = $this->googleMaps->getDetail($place[0]->place_id);

                            foreach ($detail->address_components as $component) {
                                if (in_array('administrative_area_level_1', $component->types)) {
                                    switch ($component->long_name) {
                                        case 'Hlavní město Praha':
                                            $listing->setPlace(ListingPlace::PRAHA);
                                            break;
                                        case 'Středočeský kraj':
                                            $listing->setPlace(ListingPlace::STREDOCESKY_KRAJ);
                                            break;
                                        case 'Karlovarský kraj':
                                            $listing->setPlace(ListingPlace::KARLOVARSKY_KRAJ);
                                            break;
                                        case 'Ústecký kraj':
                                            $listing->setPlace(ListingPlace::USTECKY_KRAJ);
                                            break;
                                        case 'Liberecký kraj':
                                            $listing->setPlace(ListingPlace::LIBERECKY_KRAJ);
                                            break;
                                        case 'Plzeňský kraj':
                                            $listing->setPlace(ListingPlace::PLZENSKY_KRAJ);
                                            break;
                                        case 'Jihočeský kraj':
                                            $listing->setPlace(ListingPlace::JIHOCESKY_KRAJ);
                                            break;
                                        case 'Královéhradecký kraj':
                                            $listing->setPlace(ListingPlace::KRALOVEHRADECKY_KRAJ);
                                            break;
                                        case 'Pardubický kraj':
                                            $listing->setPlace(ListingPlace::PARDUBICKY_KRAJ);
                                            break;
                                        case 'Kraj Vysočina':
                                            $listing->setPlace(ListingPlace::VYSOCINA);
                                            break;
                                        case 'Moravskoslezský kraj':
                                            $listing->setPlace(ListingPlace::MORAVSKOSLEZSKY_KRAJ);
                                            break;
                                        case 'Olomoucký kraj':
                                            $listing->setPlace(ListingPlace::OLOMOUCKY_KRAJ);
                                            break;
                                        case 'Jihomoravský kraj':
                                            $listing->setPlace(ListingPlace::JIHOMORAVSKY_KRAJ);
                                            break;
                                        case 'Zlínský kraj':
                                            $listing->setPlace(ListingPlace::ZLINSKY_KRAJ);
                                            break;
                                    }
                                }

                                if (in_array('administrative_area_level_2', $component->types)) {
                                    $listing->setCity($component->long_name);
                                }
                            }
                        }

                        break;
                }
            }

            $this->entityManager->persist($listing);
        }

        $this->entityManager->flush();

        return 0;
    }

}
