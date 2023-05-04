<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'texts')]
class Text extends AbstractEntity
{

    use TId;

    #[ORM\Column(type: "string", length: 255, unique: true, nullable: false)]
    private string $hash;

    #[ORM\Column(type: "text", nullable: false)]
    private string $original;

    #[ORM\Column(type: "text", nullable: false)]
    private string $text;

    public function getHash(): string
    {
        return $this->hash;
    }

    public function setHash(string $hash): Text
    {
        $this->hash = $hash;
        return $this;
    }

    public function getOriginal(): string
    {
        return $this->original;
    }

    public function setOriginal(string $original): Text
    {
        $this->original = $original;
        return $this;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): Text
    {
        $this->text = $text;
        return $this;
    }

}
