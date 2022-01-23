<?php

namespace App\Models;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\FcmOptions;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\WebPushConfig;
use Nette\Database\Explorer;
use Nette\SmartObject;

final class Notifications
{

    use SmartObject;

    private Messaging $messaging;

    public function __construct(private Explorer $database)
    {
        $factory = (new Factory())->withServiceAccount(__DIR__ . '/../config/pravnipozice-cz.json');
        $this->messaging = $factory->createMessaging();
    }

    public function sendToAll(int $id, string $title, string $body) : void
    {
        $offset = 0;
        $total = $this->database->table('notifications')->count();

        while ($offset <= $total) {
            $tokens = $this->database->table('notifications')
                ->limit(500, $offset)
                ->fetchPairs('token', 'token');

            $message = CloudMessage::new();

            $message->withNotification(
                Notification::create($title, $body, 'https://pravnipozice.cz/apple-touch-icon.png')
            );
            $message->withWebPushConfig(WebPushConfig::fromArray([
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'icon' => 'https://pravnipozice.cz/apple-touch-icon.png',
                    'requireInteraction' => true,
                ],
                'fcm_options' => [
                    'link' => 'https://pravnipozice/d/' . $id
                ]
            ]));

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