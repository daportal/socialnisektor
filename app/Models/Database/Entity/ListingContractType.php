<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\EnhancedEnum;

enum ListingContractType: string
{

    use EnhancedEnum;

    case PLNY = 'Plný';
    case CASTECNY = 'Částečný';
    case BRIGADA = 'Brigáda';
    case PRAXE = 'Praxe';

}
