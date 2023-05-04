<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\EnhancedEnum;

enum ListingPlace: string
{

    use EnhancedEnum;

    case PRAHA = 'Praha';
    case STREDOCESKY_KRAJ = 'Středočeský';
    case KARLOVARSKY_KRAJ = 'Karlovarský';
    case USTECKY_KRAJ = 'Ústecký';
    case LIBERECKY_KRAJ = 'Liberecký';
    case PLZENSKY_KRAJ = 'Plzeňský';
    case JIHOCESKY_KRAJ = 'Jihočeský';
    case KRALOVEHRADECKY_KRAJ = 'Královehradecký';
    case PARDUBICKY_KRAJ = 'Pardubický';
    case VYSOCINA = 'Vysočina';
    case MORAVSKOSLEZSKY_KRAJ = 'Moravskoslezský';
    case OLOMOUCKY_KRAJ = 'Olomoucký';
    case JIHOMORAVSKY_KRAJ = 'Jihomoravský';
    case ZLINSKY_KRAJ = 'Zlínský';

}
