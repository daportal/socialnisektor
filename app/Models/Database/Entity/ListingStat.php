<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'listings_stats')]
#[ORM\HasLifecycleCallbacks]
class ListingStat extends AbstractEntity
{

    use TId;

    #[ORM\ManyToOne(targetEntity: Listing::class, inversedBy: 'stats')]
    private Listing $listing;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $views;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $clicks;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $date;

    public function getListing(): Listing
    {
        return $this->listing;
    }

    public function setListing(Listing $listing): ListingStat
    {
        $this->listing = $listing;
        return $this;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function setViews(int $views): ListingStat
    {
        $this->views = $views;
        return $this;
    }

    public function getClicks(): int
    {
        return $this->clicks;
    }

    public function setClicks(int $clicks): ListingStat
    {
        $this->clicks = $clicks;
        return $this;
    }

    public function getDate(): \DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): ListingStat
    {
        $this->date = $date;
        return $this;
    }

}