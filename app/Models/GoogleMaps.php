<?php

declare(strict_types=1);

namespace App\Models;

use Beste\Json;
use GuzzleHttp\Client;
use Nette\SmartObject;

final class GoogleMaps
{

    use SmartObject;

    private Client $client;

    public function __construct(private string $key)
    {
        $this->client = new Client([
            'base_uri' => 'https://maps.googleapis.com/maps/api/place/'
        ]);
    }

    public function findPlace(string $name, string $street, string $streetNo, string $city, string $zip)
    {
        $response = $this->client->get('findplacefromtext/json', [
            'query' => [
                'key' => $this->key,
                'input' => "$name, $street $streetNo, $city $zip",
                'inputtype' => 'textquery',
                'fields' => 'name,formatted_address,place_id'
            ]
        ]);

        $json = Json::decode((string)$response->getBody());

        return $json->candidates;
    }

    public function getDetail(string $place_id)
    {
        $response = $this->client->get('details/json', [
            'query' => [
                'key' => $this->key,
                'place_id' => $place_id,
                'language' => 'cs',
                'fields' => 'url,rating,review,user_ratings_total'
            ]
        ]);

        $json = Json::decode((string)$response->getBody());

        return $json->result;
    }

}