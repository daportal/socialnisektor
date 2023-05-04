<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\EnhancedEnum;

enum ListingEducation: string
{

    use EnhancedEnum;

    case NEZALEZI = 'Nezáleží';
    case STREDOSKOLSKE = 'Středoškolské s maturitou';
    case VYSOKOSKOLSKE = 'Vysokoškolské';

}
