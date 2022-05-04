<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class OfficeGoogle
{

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $id;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $url;

    #[ORM\Column(type: "float", nullable: true)]
    private ?float $rating;

    #[ORM\Column(type: "integer", nullable: true)]
    private ?int $ratingCount;

    #[ORM\Column(type: "boolean", nullable: false)]
    private bool $ignore = false;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): OfficeGoogle
    {
        $this->id = $id;
        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): OfficeGoogle
    {
        $this->url = $url;
        return $this;
    }

    public function getRating(): ?float
    {
        return $this->rating;
    }

    public function setRating(?float $rating): OfficeGoogle
    {
        $this->rating = $rating;
        return $this;
    }

    public function getRatingCount(): ?int
    {
        return $this->ratingCount;
    }

    public function setRatingCount(?int $ratingCount): OfficeGoogle
    {
        $this->ratingCount = $ratingCount;
        return $this;
    }

    public function isIgnore(): bool
    {
        return $this->ignore;
    }

    public function setIgnore(bool $ignore): OfficeGoogle
    {
        $this->ignore = $ignore;
        return $this;
    }

}