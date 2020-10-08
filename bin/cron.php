<?php

require __DIR__ . '/../vendor/autoload.php';

$container = \App\Bootstrap::boot()
    ->createContainer();

\Tracy\Debugger::enable('production', __DIR__ . '/../log', null);

$database = $container->getByType('Nette\Database\Context');

$expired = $database->table('users')->where([
    'expiration <= ?' => new DateTime()
]);

foreach ($expired as $e) {
    $e->update(['expiration' => null, 'paid' => 0]);
}