<?php

namespace App\Models;

use GuzzleHttp\Client;
use Nette\DI\Container;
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

    /**
     * @param string $token
     * @return bool
     * @throws JsonException
     */
    public function verify(string $token) : bool
    {
        $response = $this->client->post('siteverify', [
            'form_params' => [
                'secret' => $this->secret,
                'response' => $token
            ]
        ]);

        $json = Json::decode($response->getBody());

        return $json->success;
    }

}