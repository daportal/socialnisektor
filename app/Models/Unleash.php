<?php

namespace App\Models;

use Unleash\Client\UnleashBuilder;

final class Unleash
{

    public static function create(UnleashContextProvider $contextProvider) : \Unleash\Client\Unleash
    {
        return UnleashBuilder::createForGitlab()
            ->withAppName('PravniPozice')
            ->withInstanceId('oaCYsco1PxxyPiBQbUXt')
            ->withAppUrl('https://gitlab.com/api/v4/feature_flags/unleash/19191641')
            ->withContextProvider($contextProvider)
            ->build();
    }

}