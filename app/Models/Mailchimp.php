<?php declare(strict_types = 1);

namespace App\Models;

use MailchimpMarketing\ApiClient;
use Nette\SmartObject;
use Nette\Utils\Strings;
use Throwable;
use Tracy\Debugger;
use Tracy\ILogger;

final class Mailchimp
{

	use SmartObject;

	private ApiClient $client;

	public function __construct()
	{
		$this->client = new ApiClient();
		$this->client->setConfig([
			'apiKey' => '92773fafdcde59ad3b6e87084d8e1748-us19',
			'server' => 'us19',
		]);
	}

	public function addContact(string $email, string $region = 'vse', string $type = 'uchazec'): void
	{
		try {
			$response = $this->client->lists->addListMember('2e2d0d92fc', [
				'email_address' => $email,
				'status' => 'subscribed',
				'merge_fields' => [
					'KRAJ' => $region === '' ? 'vse' : Strings::webalize($region),
					'TYP' => $type,
				],
			]);
		} catch (Throwable $ex) {
			Debugger::log($ex->getMessage(), ILogger::CRITICAL);
		}
	}

    public function setExpired(string $email): void
    {
        try {
            $this->client->lists->createSegmentMember('2e2d0d92fc', '6250349', [
                'email_address' => $email
            ]);
        } catch (Throwable $ex) {
            Debugger::log($ex->getMessage(), ILogger::CRITICAL);
        }
    }

}
