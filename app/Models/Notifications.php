<?php declare(strict_types = 1);

namespace App\Models;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\RawMessageFromArray;
use Nette\Database\Explorer;
use Nette\Database\UniqueConstraintViolationException;
use Nette\SmartObject;
use Nette\Utils\DateTime;

final class Notifications
{

	use SmartObject;

	private Messaging $messaging;

	public function __construct(private Explorer $database)
	{
		$factory = (new Factory())->withServiceAccount(__DIR__ . '/../../config/pravnipozice-cz.json');
		$this->messaging = $factory->createMessaging();
	}

	public function checkNotificationsToken(string $token): bool
	{
		return (bool) $this->database->table('notifications')->where('token', $token)->fetch();
	}

	public function saveNotificationsToken(string $token, ?int $district): void
	{
		try {
			$this->database->table('notifications')->insert([
				'token' => $token,
				'district' => $district,
				'subscribed_on' => new DateTime(),
			]);
		} catch (UniqueConstraintViolationException) {

		}
	}

	public function deleteNotificationsToken(string $token): void
	{
		$this->database->table('notifications')->where('token', $token)->delete();
	}

	public function sendToAll(int $id, string $title, string $body): void
	{
		$offset = 0;
		$total = $this->database->table('notifications')->count();

		while ($offset <= $total) {
			$tokens = $this->database->table('notifications')
				->limit(500, $offset)
				->fetchPairs('token', 'token');

			$message = new RawMessageFromArray([
				'notification' => [
					'title' => $title,
					'body' => $body,
					'image' => 'https://pravnipozice.cz/apple-touch-icon.png',
				],
				'webpush' => [
					'notification' => [
						'title' => $title,
						'body' => $body,
						'icon' => 'https://pravnipozice.cz/apple-touch-icon.png',
						'requireInteraction' => true,
						'actions' => [ ['title' => 'Zobrazit', 'action' => 'https://pravnipozice.cz/d/' . $id] ],
					],
					'fcm_options' => [
						'link' => 'https://pravnipozice.cz/d/' . $id,
					],
				],
				'data' => [
					'title' => $title,
					'icon' => 'https://pravnipozice.cz/apple-touch-icon.png',
					'action' => 'https://pravnipozice.cz/d/' . $id,
				],
			]);

			$result = $this->messaging->sendMulticast($message, array_keys($tokens));

			if ($result->hasFailures()) {
				foreach ($result->failures()->getItems() as $failure) {
					echo $failure->error()->getMessage() . PHP_EOL;
				}
			}

			$offset += 500;
		}
	}

}
