<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use App\Models\Database\Repository\OfficeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OfficeRepository::class)]
#[ORM\Table(name: 'offices')]
#[ORM\HasLifecycleCallbacks]
class Office extends AbstractEntity
{

    use TId;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $name;

    #[ORM\Column(type: "integer", nullable: false)]
    private int $ic;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $form;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $www;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $email;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $phone;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $street;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $streetNo;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $city;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $zip;

    #[ORM\Column(type: "float", nullable: false)]
    private float $lat;

    #[ORM\Column(type: "float", nullable: false)]
    private float $lng;

    #[ORM\Embedded(class: OfficeGoogle::class, columnPrefix: "google_")]
    private OfficeGoogle $google;

    public function __construct()
    {
        $this->google = new OfficeGoogle();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): Office
    {
        $this->name = $name;
        return $this;
    }

    public function getForm(): string
    {
        return $this->form;
    }

    public function setForm(string $form): Office
    {
        $this->form = $form;
        return $this;
    }

    public function getIc(): int
    {
        return $this->ic;
    }

    public function setIc(int $ic): Office
    {
        $this->ic = $ic;
        return $this;
    }

    public function getStreetNo(): string
    {
        return $this->streetNo;
    }

    public function setStreetNo(string $streetNo): Office
    {
        $this->streetNo = $streetNo;
        return $this;
    }

    public function getWww(): ?string
    {
        return $this->www;
    }

    public function setWww(?string $www): Office
    {
        $this->www = $www;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): Office
    {
        $this->email = $email;
        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): Office
    {
        $this->phone = $phone;
        return $this;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): Office
    {
        $this->street = $street;
        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): Office
    {
        $this->city = $city;
        return $this;
    }

    public function getZip(): string
    {
        return $this->zip;
    }

    public function setZip(string $zip): Office
    {
        $this->zip = $zip;
        return $this;
    }

    public function getLat(): float
    {
        return $this->lat;
    }

    public function setLat(float $lat): Office
    {
        $this->lat = $lat;
        return $this;
    }

    public function getLng(): float
    {
        return $this->lng;
    }

    public function setLng(float $lng): Office
    {
        $this->lng = $lng;
        return $this;
    }

    public function getGoogle(): OfficeGoogle
    {
        return $this->google;
    }

}