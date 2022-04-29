<?php

namespace App\Models;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Nette\SmartObject;
use Nette\Utils\Json;
use Nette\Utils\JsonException;

final class Recaptcha
{
    use SmartObject;

    /** @var Client */
    private Client $client;

    public function __construct(private string $secret)
    {
        $this->client = new Client([
            'base_uri' => 'https://www.google.com/recaptcha/api/'
        ]);
    }

    public function verify(string $token): bool
    {
        try {
            $response = $this->client->post('siteverify', [
                'form_params' => [
                    'secret' => $this->secret,
                    'response' => $token
                ]
            ]);

            $json = Json::decode($response->getBody());
        } catch (GuzzleException|JsonException) {
            return false;
        }

        return $json->success;
    }

}