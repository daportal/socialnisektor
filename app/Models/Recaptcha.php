<?php

namespace App\Models;

use GuzzleHttp\Client;
use Nette\DI\Container;
use Nette\SmartObject;
use Nette\Utils\Json;

final class Recaptcha
{
    use SmartObject;

    /** @var Client */
    private $client;

    /** @var string */
    private $secret;

    public function __construct(Container $container)
    {
        $this->client = new Client([
            'base_uri' => 'https://www.google.com/recaptcha/api/'
        ]);

        $this->secret = $container->getParameters()['recaptcha']['secretKey'];
    }

    /**
     * @param string $token
     * @return bool
     * @throws \Nette\Utils\JsonException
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