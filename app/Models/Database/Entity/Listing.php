<?php declare(strict_types = 1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use App\Models\Database\Repository\ListingRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use DOMDocument;
use DOMXPath;
use Nette\Utils\Random;

#[ORM\Entity(repositoryClass: ListingRepository::class)]
#[ORM\Table(name: 'listings')]
#[ORM\HasLifecycleCallbacks]
class Listing extends AbstractEntity
{

	use TId;

	#[ORM\Column(type: 'datetime', nullable: false)]
	protected DateTime $inserted;

    #[ORM\Column(type: 'datetime', nullable: true)]
    public ?DateTime $validTo;

	#[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'listings')]
	private User $user;

	#[ORM\Column(type: 'integer', nullable: true)]
	private ?int $type;

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $title = '';

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $jobtitle = '';

	#[ORM\Column(type: 'text', nullable: false)]
	private string $description = '';

	#[ORM\Column(type: 'string', length: 255, nullable: false, enumType: ListingPlace::class)]
	private ListingPlace $place = ListingPlace::PRAHA;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $city = '';

    #[ORM\Column(type: 'string', length: 255, nullable: true, enumType: ListingJobType::class)]
    private ?ListingJobType $jobType = ListingJobType::SLUZEBNI_POMER;

    #[ORM\Column(type: 'string', length: 255, nullable: false, enumType: ListingEducation::class)]
    private ListingEducation $education = ListingEducation::NEZALEZI;

    #[ORM\Column(type: 'string', length: 255, nullable: false, enumType: ListingContractType::class)]
    private ListingContractType $contractType = ListingContractType::PLNY;

	#[ORM\Column(type: 'integer', nullable: false)]
	private int $salaryFrom = 0;

	#[ORM\Column(type: 'integer', nullable: false)]
	private int $salaryTo = 0;

	#[ORM\Column(type: 'text', nullable: false)]
	private string $content = '';

	#[ORM\Column(type: 'boolean', nullable: false)]
	private bool $hourly = false;

	#[ORM\Column(type: 'datetime', nullable: true)]
	private ?DateTime $promoted;

	#[ORM\Column(type: 'boolean', nullable: false)]
	private bool $notified = false;

	#[ORM\Column(type: 'datetime', nullable: true)]
	private ?DateTime $scraped;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private ?string $token;

	#[ORM\Column(type: 'boolean', nullable: false)]
	private bool $new = false;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $sourceName;

    #[ORM\Column(type: 'string', length: 255, unique: true, nullable: true)]
    private ?string $sourceUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $sourceCompany;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $sourceEmail;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $sourcePhone;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $url = null;

    #[ORM\OneToMany(mappedBy: 'listing', targetEntity: Invoice::class)]
    private Collection $invoices;

    #[ORM\OneToMany(mappedBy: 'listing', targetEntity: ListingStat::class, fetch: "EXTRA_LAZY")]
    private Collection $stats;

    public function __construct()
    {
        $this->invoices = new ArrayCollection();
        $this->stats = new ArrayCollection();
    }

    public function getInserted(): DateTime
	{
		return $this->inserted;
	}

	#[ORM\PrePersist]
	public function setInserted(): void
	{
		$this->inserted = new DateTime();
	}

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): Listing
    {
        $this->url = $url;
        return $this;
    }

    public function hasUnpaidInvoice(): bool
    {
        /** @var Invoice $invoice */
        foreach ($this->invoices as $invoice) {
            if ($invoice->getPaymentId() === 0) {
                return true;
            }
        }

        return false;
    }

    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): Listing
    {
        $this->city = $city;
        return $this;
    }

    public function get48hStats(): ?int
    {
        $date = new DateTime();
        $date->sub(new \DateInterval('PT48H'));

        $criteria = new Criteria();
        $criteria->where($criteria::expr()->gte('date', $date));

        return array_reduce($this->stats->matching($criteria)->toArray(), function ($sum, $item) {
            $sum += $item->getViews();
            return $sum;
        });
    }

    public function get3dStats(): ?int
    {
        $date = new DateTime();
        $date->sub(new \DateInterval('P3D'));

        $criteria = new Criteria();
        $criteria->where($criteria::expr()->gte('date', $date));
        return array_reduce($this->stats->matching($criteria)->toArray(), function ($sum, $item) {
            $sum += $item->getViews();
            return $sum;
        });
    }

    public function get7dStats(): ?int
    {
        $date = new DateTime();
        $date->sub(new \DateInterval('P7D'));

        $criteria = new Criteria();
        $criteria->where($criteria::expr()->gte('date', $date));

        return array_reduce($this->stats->matching($criteria)->toArray(), function ($sum, $item) {
            $sum += $item->getViews();
            return $sum;
        });
    }

    public function getStats(): ?int
    {
        return array_reduce($this->stats->toArray(), function ($sum, $item) {
            $sum += $item->getViews();
            return $sum;
        });
    }

	public function getType(): ?int
	{
		return $this->type;
	}

	public function setType(?int $type): Listing
	{
		$this->type = $type;

		return $this;
	}

	public function getUser(): ?User
	{
		return $this->user;
	}

	public function setUser(?User $user): self
	{
		$user->addListing($this);
		$this->user = $user;

		return $this;
	}

	public function getTitle(): string
	{
		return $this->title;
	}

	public function setTitle(string $title): Listing
	{
		$this->title = $title;

		return $this;
	}

	public function getJobtitle(): string
	{
		return $this->jobtitle;
	}

	public function setJobtitle(string $jobtitle): Listing
	{
		$this->jobtitle = $jobtitle;

		return $this;
	}

	public function getDescription(): string
	{
		return $this->description;
	}

	public function setDescription(string $description): Listing
	{
		$this->description = $description;

		return $this;
	}

	public function getPlace(): ListingPlace
	{
		return $this->place;
	}

	public function setPlace(?ListingPlace $place): Listing
	{
        if ($place === null) {
            $place = ListingPlace::PRAHA;
        }

		$this->place = $place;

		return $this;
	}

    public function getValidTo(): ?DateTime
    {
        return $this->validTo;
    }

    public function setValidTo(?DateTime $validTo): Listing
    {
        $this->validTo = $validTo;
        return $this;
    }

    public function getJobType(): ?ListingJobType
    {
        return $this->jobType;
    }

    public function setJobType(?ListingJobType $jobType): Listing
    {
        $this->jobType = $jobType;
        return $this;
    }

    public function getEducation(): ListingEducation
    {
        return $this->education;
    }

    public function setEducation(ListingEducation $education): Listing
    {
        $this->education = $education;
        return $this;
    }

    public function getContractType(): ListingContractType
    {
        return $this->contractType;
    }

    public function setContractType(ListingContractType $contractType): Listing
    {
        $this->contractType = $contractType;
        return $this;
    }

	public function getSalaryFrom(): int
	{
		return $this->salaryFrom;
	}

	public function setSalaryFrom(int $salaryFrom): Listing
	{
		$this->salaryFrom = $salaryFrom;

		return $this;
	}

	public function getSalaryTo(): int
	{
		return $this->salaryTo;
	}

	public function setSalaryTo(int $salaryTo): Listing
	{
		$this->salaryTo = $salaryTo;

		return $this;
	}

	public function getContent(): string
	{
		return $this->content;
	}

	public function setContent(string $content): Listing
	{
		$this->content = $this->normalizeHtml($content);

		return $this;
	}

	public function isHourly(): bool
	{
		return $this->hourly;
	}

	public function setHourly(bool $hourly): Listing
	{
		$this->hourly = $hourly;

		return $this;
	}

	public function getPromoted(): ?DateTime
	{
		return $this->promoted;
	}

	public function setPromoted(?DateTime $promoted): Listing
	{
		$this->promoted = $promoted;

		return $this;
	}

	public function isNotified(): bool
	{
		return $this->notified;
	}

	public function setNotified(bool $notified): Listing
	{
		$this->notified = $notified;

		return $this;
	}

	public function getScraped(): ?DateTime
	{
		return $this->scraped;
	}

	public function setScraped(?DateTime $scraped): Listing
	{
		$this->scraped = $scraped;

		return $this;
	}

	public function getToken(): ?string
	{
		return $this->token;
	}

	#[ORM\PrePersist]
	public function setToken(): void
	{
		$this->token = Random::generate(32);
	}

	public function isNew(): bool
	{
		return $this->new;
	}

	public function setNew(bool $new): Listing
	{
		$this->new = $new;

		return $this;
	}

    public function getSourceName(): ?string
    {
        return $this->sourceName;
    }

    public function setSourceName(?string $sourceName): Listing
    {
        $this->sourceName = $sourceName;
        return $this;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(?string $sourceUrl): Listing
    {
        $this->sourceUrl = $sourceUrl;
        return $this;
    }

    public function getSourceCompany(): ?string
    {
        return $this->sourceCompany;
    }

    public function setSourceCompany(?string $sourceCompany): Listing
    {
        $this->sourceCompany = $sourceCompany;
        return $this;
    }

    public function getSourceEmail(): ?string
    {
        return $this->sourceEmail;
    }

    public function setSourceEmail(?string $sourceEmail): Listing
    {
        $this->sourceEmail = $sourceEmail;
        return $this;
    }

    public function getSourcePhone(): ?string
    {
        return $this->sourcePhone;
    }

    public function setSourcePhone(?string $sourcePhone): Listing
    {
        $this->sourcePhone = $sourcePhone;
        return $this;
    }

	private function normalizeHtml(string $input): string
	{
		$html = new DOMDocument('5.0', 'utf-8');
		$html->loadHtml(mb_convert_encoding(strip_tags($input, '<p><ul><ol><li><i><b><strong><em><br>'), 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

		$xpath = new DOMXPath($html);
		$nodes = $xpath->query('//@*');

		foreach ($nodes as $node) {
			if ($node->nodeName !== 'style') {
				$node->parentNode->removeAttribute($node->nodeName);
			}
		}

		return $html->saveHtml();
	}

}
