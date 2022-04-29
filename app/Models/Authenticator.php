<?php declare(strict_types = 1);

namespace App\Models;

use App\Models\Database\Entity\User;
use App\Models\Database\Entity\UserRecovery;
use App\Models\Database\Entity\UserVerification;
use App\Models\Database\EntityManager;
use GuzzleHttp\Client;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\SmartObject;
use Nette\Utils\Random;
use SimpleXMLElement;
use Throwable;
use function Sentry\captureException;

final class Authenticator implements \Nette\Security\Authenticator
{

	use SmartObject;

	public function __construct(private EntityManager $entityManager, private Passwords $passwords)
	{
	}

	/**
	 * @throws AuthenticationException
	 */
	public function authenticate(string $user, string $password): IIdentity
	{
		$user = $this->entityManager->getUserRepository()->findOneByEmail(strtolower($user));

		if (!$user) {
			throw new AuthenticationException('User does not exist.');
		}

		if (!$this->passwords->verify($password, $user->getPassword())) {
			throw new AuthenticationException('Wrong password.');
		}

		if ($this->passwords->needsRehash($user->getPassword())) {
			$user->setPassword($this->passwords->hash($password));
			$this->entityManager->flush();
		}

		return $user->toIdentity();
	}

	public function createVerification(int $user_id): string
	{
		/** @var User $user */
		$user = $this->entityManager->getUserRepository()->find($user_id);

		$token = Random::generate(32);

		while ($this->entityManager->getRepository(UserVerification::class)->findOneBy(['token' => $token])) {
			$token = Random::generate(32);
		}

		$verification = new UserVerification($user, $token);
		$this->entityManager->persist($verification);
		$this->entityManager->flush();

		return $token;
	}

	public function createRecovery(string $email): ?string
	{
		/** @var User $user */
		$user = $this->entityManager->getUserRepository()->findOneByEmail(strtolower($email));

		if ($user) {
			$token = Random::generate(22);

			while ($this->entityManager->getRepository(UserRecovery::class)->findOneBy(['token' => $token])) {
				$token = Random::generate(22);
			}

			$recovery = new UserRecovery($user, $token);
			$this->entityManager->persist($recovery);
			$this->entityManager->flush();

			return $token;
		}

		return null;
	}

	public function loadAresData(string $ic): array
	{
		$client = new Client();

		try {
			$result = $client->get('https://wwwinfo.mfcr.cz/cgi-bin/ares/darv_std.cgi?ico=' . $ic);
			$body = new SimpleXMLElement((string)$result->getBody());

			$ns = $body->getDocNamespaces();
			$data = $body->children($ns['are']);

			if (intval($data->Odpoved->Pocet_zaznamu[0]) > 0) {
				$address = $data->Odpoved->Zaznam->Identifikace->Adresa_ARES->children($ns['dtt']);

				return [
					'company' => strval($data->Odpoved->Zaznam->Obchodni_firma[0]),
					'street' => $address->Nazev_ulice . ' ' . $address->Cislo_domovni,
					'city' => strval($address->Nazev_obce),
					'zip' => strval($address->PSC),
				];
			}
		} catch (Throwable $ex) {
			captureException($ex);
		}

		return [];
	}

}
