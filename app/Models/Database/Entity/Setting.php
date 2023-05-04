<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'settings')]
class Setting extends AbstractEntity
{

    use TId;

    #[ORM\Column(type: "string", length: 255, unique: true, nullable: false)]
    private string $key;

    #[ORM\Column(type: "text", nullable: false)]
    private string $value;

}
