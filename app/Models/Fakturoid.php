<?php declare(strict_types = 1);

namespace App\Models;

use App\Models\Database\Entity\Invoice;
use App\Models\Database\Entity\User;
use GuzzleHttp\Client;
use Nette\SmartObject;
use Nette\Utils\Json;
use Throwable;
use Tracy\Debugger;
use Tracy\ILogger;

final class Fakturoid
{

	use SmartObject;

    const BASE_PRICE = 150;

	private Client $client;

	public function __construct(private string $key, private string $slug)
	{
		$this->client = new Client([
			'base_uri' => 'https://app.fakturoid.cz/api/v2/',
            'headers' => [
                'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
            ],
            'auth' => ['info@pravnipozice.cz', $this->key],
		]);
	}

	public function createContact(User $user): ?int
	{
		try {
			$response = $this->client->post('accounts/' . $this->slug . '/subjects.json', [
				'json' => [
					'custom_id' => $user->getId(),
					'name' => $user->getCompany(),
					'street' => $user->getStreet(),
					'city' => $user->getCity(),
					'zip' => $user->getZip(),
					'registration_no' => $user->getIc(),
					'email' => $user->getEmail(),
					'phone' => $user->getPhone(),
				],
			]);

			$json = Json::decode((string)$response->getBody());

			return $json->id;
		} catch (Throwable $ex) {
			if ($ex->getCode() === 422) {
				$record_id = $this->findContact($user->getId());

				$response = $this->client->patch('accounts/' . $this->slug . '/subjects/' . $record_id . '.json', [
					'json' => [
						'custom_id' => $user->getId(),
						'name' => $user->getCompany(),
						'street' => $user->getStreet(),
						'city' => $user->getCity(),
						'zip' => $user->getZip(),
						'registration_no' => $user->getIc(),
						'email' => $user->getEmail(),
						'phone' => $user->getPhone(),
					],
				]);

				return $record_id;
			}

			Debugger::log($ex->getMessage(), ILogger::ERROR);

			return null;
		}
	}

	public function findContact(int $user_id): ?int
	{
		try {
			$response = $this->client->get('accounts/' . $this->slug . '/subjects.json', [
				'query' => [
					'custom_id' => $user_id,
				],
			]);

			$json = Json::decode((string)$response->getBody());

			return $json[0]->id;
		} catch (Throwable $ex) {
			Debugger::log($ex->getMessage(), ILogger::ERROR);

			return null;
		}
	}

	public function createInvoice(Invoice $invoice): ?int
	{
		$contact_id = $this->findContact($invoice->getUser()->getId());

		try {
			$response = $this->client->post('accounts/' . $this->slug . '/invoices.json', [
				'json' => [
					'custom_id' => $invoice->getId(),
					'subject_id' => $contact_id,
					'currency' => 'CZK',
					'payment_method' => 'bank',
					'due' => 7,
					'proforma' => true,
					'enabled_reminders' => false,
					'lines' => [
						'name' => 'VerejnySektor.cz - Propagace inzerátu č. ' . $invoice->getListing()->getId() . ' na ' . $invoice->getPlan() . ' dní',
						'quantity' => 1,
						'unit_price' => $invoice->getPrice(),
					],
				],
			]);

			$json = Json::decode((string)$response->getBody());

			$this->client->post('accounts/' . $this->slug . '/invoices/' . $json->id . '/fire.json', [
				'query' => [
					'event' => 'deliver',
				],
			]);

			return $json->id;
		} catch (Throwable $ex) {
			Debugger::log($ex->getMessage(), ILogger::ERROR);

			return null;
		}
	}

}
