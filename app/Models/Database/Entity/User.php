<?php declare(strict_types = 1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use App\Models\Database\Repository\UserRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Nette\Security\SimpleIdentity;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
class User extends AbstractEntity
{

	use TId;

	#[ORM\Column(type: 'datetime', nullable: false)]
	protected DateTime $registered;

	#[ORM\Column(type: 'string', length: 255, unique: true, nullable: false)]
	private string $email;

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $password;

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $company;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $phone = null;

	#[ORM\Column(type: 'boolean', nullable: false)]
	private bool $verified = false;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $ic = null;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $street = null;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $city = null;

	#[ORM\Column(type: 'integer', nullable: true)]
	private ?int $zip = null;

	#[ORM\Column(type: 'text', nullable: true)]
	private ?string $description = null;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $web = null;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $linkedin = null;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $contact = null;

	#[ORM\Column(type: 'boolean', nullable: false)]
	private bool $image = false;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $slots = 0;

	#[ORM\Column(type: 'datetime', nullable: true)]
	private ?DateTime $scraped = null;

	#[ORM\OneToMany(mappedBy: 'user', targetEntity: Listing::class)]
	private Collection $listings;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Invoice::class)]
    private Collection $invoices;

	public function __construct(string $email, string $password, string $company)
	{
        $this->listings = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->email = $email;
        $this->password = $password;
        $this->company = $company;
	}

    public function getSlots(): int
    {
        return $this->slots;
    }

    public function setSlots(int $slots): User
    {
        $this->slots = $slots;
        return $this;
    }

	public function getRegistered(): DateTime
	{
		return $this->registered;
	}

	#[ORM\PrePersist]
	public function setRegistered(): void
	{
		$this->registered = new DateTime();
	}

	public function getEmail(): string
	{
		return $this->email;
	}

	public function setEmail(string $email): self
	{
		$this->email = $email;

		return $this;
	}

	public function getPassword(): ?string
	{
		return $this->password;
	}

	public function setPassword(?string $password): self
	{
		$this->password = $password;

		return $this;
	}

	public function getCompany(): string
	{
		return $this->company;
	}

	public function setCompany(string $company): User
	{
		$this->company = $company;

		return $this;
	}

	public function getPhone(): ?string
	{
		return $this->phone;
	}

	public function setPhone(?string $phone): User
	{
		$this->phone = $phone;

		return $this;
	}

	public function isVerified(): bool
	{
		return $this->verified;
	}

	public function setVerified(bool $verified): User
	{
		$this->verified = $verified;

		return $this;
	}

	public function getIc(): ?string
	{
		return $this->ic;
	}

	public function setIc(?string $ic): User
	{
		$this->ic = $ic;

		return $this;
	}

	public function getStreet(): ?string
	{
		return $this->street;
	}

	public function setStreet(?string $street): User
	{
		$this->street = $street;

		return $this;
	}

	public function getCity(): ?string
	{
		return $this->city;
	}

	public function setCity(?string $city): User
	{
		$this->city = $city;

		return $this;
	}

	public function getZip(): ?int
	{
		return $this->zip;
	}

	public function setZip(?int $zip): User
	{
		$this->zip = $zip;

		return $this;
	}

	public function getDescription(): ?string
	{
		return $this->description;
	}

	public function setDescription(?string $description): User
	{
		$this->description = $description;

		return $this;
	}

	public function getWeb(): ?string
	{
		return $this->web;
	}

	public function setWeb(?string $web): User
	{
		$this->web = $web;

		return $this;
	}

	public function getLinkedin(): ?string
	{
		return $this->linkedin;
	}

	public function setLinkedin(?string $linkedin): User
	{
		$this->linkedin = $linkedin;

		return $this;
	}

	public function getContact(): ?string
	{
		return $this->contact;
	}

	public function setContact(?string $contact): User
	{
		$this->contact = $contact;

		return $this;
	}

	public function isImage(): bool
	{
		return $this->image;
	}

	public function setImage(bool $image): User
	{
		$this->image = $image;

		return $this;
	}

	public function getScraped(): ?DateTime
	{
		return $this->scraped;
	}

	public function setScraped(?DateTime $scraped): User
	{
		$this->scraped = $scraped;

		return $this;
	}

    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function getListings(): Collection
    {
        return $this->listings;
    }

	public function addListing(Listing $listing): void
	{
		$this->listings[] = $listing;
	}

	public function toIdentity(): SimpleIdentity
	{
		return new SimpleIdentity(
			$this->id,
			0,
			[
				'id' => $this->id,
				'email' => $this->email,
                'verified' => $this->verified,
                'registered' => $this->registered,
                'company' => $this->company,
                'phone' => $this->phone,
                'ic' => $this->ic,
                'street' => $this->street,
                'city' => $this->city,
                'zip' => $this->zip,
                'desc' => $this->description,
                'web' => $this->web,
                'linkedin' => $this->linkedin,
                'contact' => $this->contact,
                'slots' => $this->slots
			]
		);
	}

}
