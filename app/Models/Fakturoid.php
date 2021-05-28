<?php

namespace App\Models;

use GuzzleHttp\Client;
use Nette\Database\Explorer;
use Nette\SmartObject;
use Nette\Utils\Json;
use stringEncode\Exception;

final class Fakturoid
{

    use SmartObject;

    /** @var string */
    private $key;

    /** @var string */
    private $slug;

    /** @var Client */
    private $client;

    /** @var Explorer */
    private $database;

    public function __construct(Explorer $database, string $key, string $slug)
    {
        $this->database = $database;

        $this->key = $key;
        $this->slug = $slug;

        $this->client = new Client([
            'base_uri' => 'https://app.fakturoid.cz/api/v2/'
        ]);
    }

    public function createContact(int $user_id) : int
    {
        $user = $this->database->table('users')->get($user_id);

        try {
            $response = $this->client->post('accounts/' . $this->slug . '/subjects.json', [
                'headers' => [
                    'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
                ],
                'auth' => ['info@pravnipozice.cz', $this->key],
                'json' => [
                    'custom_id' => $user->id,
                    'name' => $user->company,
                    'street' => $user->street,
                    'city' => $user->city,
                    'zip' => $user->zip,
                    'registration_no' => $user->ic,
                    'email' => $user->email,
                    'phone' => $user->phone
                ]
            ]);

            $json = Json::decode($response->getBody());

            return $json->id;
        } catch (\Exception $ex) {
            if ($ex->getCode() === 422) {
                $record_id = $this->findContact($user_id);

                $response = $this->client->patch('accounts/' . $this->slug . '/subjects/' . $record_id . '.json', [
                    'headers' => [
                        'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
                    ],
                    'auth' => ['info@pravnipozice.cz', $this->key],
                    'json' => [
                        'custom_id' => $user->id,
                        'name' => $user->company,
                        'street' => $user->street,
                        'city' => $user->city,
                        'zip' => $user->zip,
                        'registration_no' => $user->ic,
                        'email' => $user->email,
                        'phone' => $user->phone
                    ]
                ]);

                return $record_id;
            }

            dump($ex);
            dump($ex->getMessage());
        }
    }

    public function findContact(int $user_id) : ?int
    {
        try {
            $response = $this->client->get('accounts/' . $this->slug . '/subjects.json', [
                'headers' => [
                    'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
                ],
                'auth' => ['info@pravnipozice.cz', $this->key],
                'query' => [
                    'custom_id' => $user_id
                ]
            ]);

            $json = Json::decode($response->getBody());

            return $json[0]->id;
        } catch (\Exception $ex) {
            return null;
        }
    }

    public function createInvoice(int $user_id, int $listing_id) : int
    {
        $contact_id = $this->findContact($user_id);

        $id = $this->database->table('invoices')->insert([
            'user_id' => $user_id,
            'listing_id' => $listing_id,
            'plan' => 1,
            'price' => ThePay::PLAN_1,
            'payment_id' => 0
        ]);

        try {
            $response = $this->client->post('accounts/' . $this->slug . '/invoices.json', [
                'headers' => [
                    'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
                ],
                'auth' => ['info@pravnipozice.cz', $this->key],
                'json' => [
                    'custom_id' => $id->getPrimary(),
                    'subject_id' => $contact_id,
                    'currency' => 'CZK',
                    'payment_method' => 'bank',
                    'due' => 10,
                    'proforma' => true,
                    'enabled_reminders' => false,
                    'attachment' => 'data:application/pdf;base64,' . base64_encode(file_get_contents('offer.pdf')),
                    'lines' => [
                        'name' => 'Propagace inzerátu č. ' . $listing_id . ' na 30 dní',
                        'quantity' => 1,
                        'unit_price' => $id->price
                    ]
                ]
            ]);

            $json = Json::decode($response->getBody());

            $this->client->post('accounts/' . $this->slug . '/invoices/' . $json->id . '/fire.json', [
                'headers' => [
                    'User-Agent' => 'PrávníPozice.cz (info@pravnipozice.cz)',
                ],
                'auth' => ['info@pravnipozice.cz', $this->key],
                'query' => [
                    'event' => 'deliver'
                ]
            ]);

            return $json->id;
        } catch (\Exception $ex) {
            dump($ex);
        }
    }
}