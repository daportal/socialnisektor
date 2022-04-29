<?php

namespace App\Presenters;

use App\Models\Database\Entity\Office;
use Nette\Utils\Strings;

final class DirectoryPresenter extends BasePresenter
{

    public function renderOffice(int $ic, string $name)
    {
        $result = $this->entityManager->getRepository(Office::class)->findOneBy(['ic' => $ic]);

        if (!$result) {
            $this->error();
        }

        $this->template->office = $result;
        $this->template->listings = $this->entityManager->getListingsRepository()->findByIc($ic);
    }

    public function renderList(string $letter = '', string $sort = 'alphabet')
    {
        if ($sort === 'alphabet') {
            $letter = substr($letter, 0, 1);
            $offices = $this->entityManager->getOfficeRepository()->findByFirstLetter($letter);
            if ($letter !== '') {
                $this->template->letterFilter = $letter;
            }
        } else {
            $offices = $this->entityManager->getOfficeRepository()->findByRating();
        }

        $this->template->offices = $offices;
        $this->template->sort = $sort;
    }

    public function handleGetLocations() : void
    {
        $offices = $this->entityManager->getOfficeRepository()->findByFirstLetter('');

        $locations = array_map(function ($item) {
            if ($item->getLat() === null || $item->getLng() === null) {
                return false;
            }

            return [
                'name' => $item->getName(),
                'slug' => Strings::webalize($item->getName()),
                'ic' => $item->getIc(),
                'lat' => $item->getLat(),
                'lng' => $item->getLng()
            ];
        }, $offices);

        $this->sendJson(['locations' => array_values($locations)]);
    }

}