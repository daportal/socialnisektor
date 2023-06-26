<?php

declare(strict_types=1);

namespace App\Models;

use GuzzleHttp\Client;
use Nette\SmartObject;
use Nette\Utils\Json;
use Tracy\Debugger;

final class Chatwoot
{

    use SmartObject;

    const USER_API_KEY = 'RHd7K2g1L2CeeKajw6bPTSos';

    const ACCOUNT_ID = 83941;

    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://app.chatwoot.com/api/v1/accounts/' . self::ACCOUNT_ID . '/',
            'headers' => [
                'api_access_token' => self::USER_API_KEY
            ]
        ]);
    }

    public function createMessage(string $email, string $message): void
    {
        $contact = $this->client->get('contacts/search', [
            'query' => [
                'q' => $email
            ]
        ]);

        $contact = Json::decode((string)$contact->getBody());

        Debugger::barDump($contact);

        $conversation = $this->client->post('conversations', [
            'json' => [
                'inbox_id' => 14281,
                'source_id' => $contact->payload[0]->contact_inboxes[0]->source_id,
                'contact_id' => $contact->payload[0]->id,
                'status' => 'open'
            ]
        ]);

        $conversation = Json::decode((string)$conversation->getBody());

        Debugger::barDump($conversation);

        $message = $this->client->post('conversations/' . $conversation->id . '/messages', [
            'json' => [
                'content' => $message,
                'message_type' => 'outgoing'
            ]
        ]);

        $message = Json::decode((string)$message->getBody());

        Debugger::barDump($message);
    }

}
