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