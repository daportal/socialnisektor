<?php declare(strict_types = 1);

namespace App\Models;

use Nette\SmartObject;
use Postmark\PostmarkClient;
use Throwable;
use Tracy\Debugger;
use Tracy\ILogger;

final class Mailer
{

	use SmartObject;

	private PostmarkClient $client;

	public function __construct(private Settings $settings)
	{
		$this->client = new PostmarkClient($settings['postmarkKey']);
	}

	public function sendEmail(string $to, int|string $templateId, array $data, ?array $att = null, ?string $replyTo = null): void
	{
		try {
			$result = $this->client->sendEmailWithTemplate(
				$this->settings['websiteEmail'],
				$to,
				$templateId,
				$data,
				true,
				null,
				true,
				$replyTo,
				null,
				null,
				null,
				$att
			);
		} catch (Throwable $ex) {
			Debugger::log($ex->getMessage(), ILogger::ERROR);
		}
	}

}
