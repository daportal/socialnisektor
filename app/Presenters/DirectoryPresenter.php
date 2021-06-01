<?php

namespace App\Presenters;

use Nette\Utils\ArrayHash;
use Nette\Utils\Strings;
use Tracy\Debugger;

final class DirectoryPresenter extends BasePresenter
{

    public function renderOffice(int $ic, string $name)
    {
        $result = $this->listings->getOffice($ic);

        if (!$result) {
            $this->error();
        }

        $this->template->office = $result[0];
        $this->template->listings = $result[1];
    }

    public function renderList(string $letter = '')
    {
        $letter = substr($letter, 0, 1);
        $offices = $this->listings->getOffices($letter);

        if ($letter !== '') {
            $this->template->letterFilter = $letter;
        }

        $this->template->offices = array_map(function ($item) {
            $arr = $item->toArray();

            $arr['letter'] = Strings::toAscii($item->name)[0];

            return ArrayHash::from($arr);
        }, $offices);
    }

    public function handleGetLocations()
    {
        $locations = array_map(function ($item) {
            if ($item->lat === null || $item->lng === null) {
                return false;
            }

            return [
                'name' => $item->name,
                'slug' => Strings::webalize($item->name),
                'ic' => $item->ic,
                'lat' => $item->lat,
                'lng' => $item->lng
            ];
        }, $this->listings->getOffices());

        $this->sendJson(['locations' => array_values($locations)]);
    }

}