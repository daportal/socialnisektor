<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoices')]
#[ORM\HasLifecycleCallbacks]
class Invoice extends AbstractEntity
{

    use TId;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'invoices')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Listing::class, inversedBy: 'invoices')]
    private Listing $listing;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $created;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $plan;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $price;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $payment_id = 0;

    public function getCreated(): \DateTime
    {
        return $this->created;
    }

    #[ORM\PrePersist]
    public function setCreated(): void
    {
        $this->created = new \DateTime();
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): Invoice
    {
        $this->user = $user;
        return $this;
    }

    public function getListing(): Listing
    {
        return $this->listing;
    }

    public function setListing(Listing $listing): Invoice
    {
        $this->listing = $listing;
        return $this;
    }

    public function getPlan(): int
    {
        return $this->plan;
    }

    public function setPlan(int $plan): Invoice
    {
        $this->plan = $plan;
        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): Invoice
    {
        $this->price = $price;
        return $this;
    }

    public function getPaymentId(): int
    {
        return $this->payment_id;
    }

}