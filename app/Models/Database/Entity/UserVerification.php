<?php declare(strict_types = 1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "users_verification")]
#[ORM\HasLifecycleCallbacks]
final class UserVerification extends AbstractEntity
{

	use TId;

	#[ORM\Column(type: 'datetime', nullable: false)]
	protected DateTime $created;

	#[ORM\OneToOne(targetEntity: User::class)]
	private User $user;

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $token;

	public function __construct(User $user, string $token)
	{
		$this->user = $user;
		$this->token = $token;
	}

	public function getCreated(): DateTime
	{
		return $this->created;
	}

	#[ORM\PrePersist]
	public function setCreated(): void
	{
		$this->created = new DateTime();
	}

	public function getUser(): User
	{
		return $this->user;
	}

	public function setUser(User $user): UserVerification
	{
		$this->user = $user;

		return $this;
	}

	public function getToken(): string
	{
		return $this->token;
	}

	public function setToken(string $token): UserVerification
	{
		$this->token = $token;

		return $this;
	}

}
