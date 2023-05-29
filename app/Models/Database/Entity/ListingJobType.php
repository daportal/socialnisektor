<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\EnhancedEnum;

enum ListingJobType: string
{

    use EnhancedEnum;

    case SLUZEBNI_POMER = 'Služební poměr';
    case ZAMESTNANECKY_POMER = 'Zaměstnanecký poměr';

    case JINY = 'Jiný';

}
