<?php declare(strict_types = 1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "users_recovery")]
#[ORM\HasLifecycleCallbacks]
final class UserRecovery extends AbstractEntity
{

	use TId;

	#[ORM\OneToOne(targetEntity: User::class)]
	private User $user;

	#[ORM\Column(type: 'string', length: 255, nullable: false)]
	private string $token;

	public function __construct(User $user, string $token)
	{
		$this->user = $user;
		$this->token = $token;
	}

	public function getUser(): User
	{
		return $this->user;
	}

	public function setUser(User $user): UserRecovery
	{
		$this->user = $user;

		return $this;
	}

	public function getToken(): string
	{
		return $this->token;
	}

	public function setToken(string $token): UserRecovery
	{
		$this->token = $token;

		return $this;
	}

}
