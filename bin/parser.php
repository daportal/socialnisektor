<?php

require __DIR__ . '/../vendor/autoload.php';

$container = \App\Bootstrap::boot()
    ->createContainer();

\Tracy\Debugger::enable('production', __DIR__ . '/../log', null);

$dsn = 'mysql:host=127.0.0.1;dbname=cak';
$user = 'filip';
$password = '1234';

$storage = new Nette\Caching\Storages\FileStorage(__DIR__ . '/../temp');
$connection = new Nette\Database\Connection($dsn, $user, $password);
$structure = new Nette\Database\Structure($connection, $storage);
$conventions = new Nette\Database\Conventions\DiscoveredConventions($structure);
$database = new Nette\Database\Explorer($connection, $structure, $conventions, $storage);

/*
$json = \Nette\Utils\Json::decode(file_get_contents(__DIR__ . '/companies.json'), \Nette\Utils\Json::FORCE_ARRAY);

foreach ($json as $record) {
    if (empty($record['data'])) {
        continue;
    }

    foreach ($record['data'] as $data) {
        if ($data['title'] === 'Firma') {
            $values = [];

            foreach ($data['data'] as $item) {
                $values[$item['key']] = $item['value'];
            }

            try {
                $database->table('offices')->insert($values);
            } catch (\Nette\Database\UniqueConstraintViolationException $ex) {
                echo "already exists";
            }
        }
    }
}
*/


/*
$offices = $database->table('offices')->where('street IS NULL');

$client = new \GuzzleHttp\Client();

foreach ($offices as $office) {
    $result = $client->get('https://wwwinfo.mfcr.cz/cgi-bin/ares/darv_std.cgi?ico=' . $office->ic);
    $body = new \SimpleXMLElement($result->getBody());

    $ns = $body->getDocNamespaces();
    $data = $body->children($ns['are']);

    echo $office->ic . ": " . intval($data->Odpoved->Pocet_zaznamu[0]) . "\n";

    if (intval($data->Odpoved->Pocet_zaznamu[0]) > 0) {
        $address = $data->Odpoved->Zaznam->Identifikace->Adresa_ARES->children($ns['dtt']);

        $office->update([
            'street' => strval($address->Nazev_ulice),
            'street_no' => strval($address->Cislo_domovni),
            'city' => strval($address->Nazev_obce),
            'zip' => strval($address->PSC)
        ]);
    } else {
        $office->delete();
    }

    //sleep(1);
}
*/

const API_KEY = 'AIzaSyDGK2EH6FNcXuTITSYOVdQuuC_-ZbiRrg4';

$client = new \GuzzleHttp\Client();

$offices = $database->table('offices')->where('lat IS NULL');

foreach ($offices as $office) {
    $result = $client->get('https://maps.googleapis.com/maps/api/geocode/json', [
        'query' => [
            'address' => $office->street . ' ' . $office->street_no . ', ' . $office->city,
            'key' => API_KEY
        ]
    ]);

    $json = json_decode($result->getBody());

    if (count($json->results) > 0) {
        $office->update([
            'lat' => $json->results[0]->geometry->location->lat,
            'lng' => $json->results[0]->geometry->location->lng
        ]);
    }
}