<?php

require __DIR__ . '/../vendor/autoload.php';

$container = \App\Bootstrap::boot()
    ->createContainer();

\Tracy\Debugger::enable('production', __DIR__ . '/../log', null);

$database = $container->getByType('Nette\Database\Context');
$mailer = $container->getByType('App\Models\Mailer');

$date = new \Nette\Utils\DateTime();
$date->sub(new \DateInterval('P14D'));

$expired = $database->table('listings')->where([
    'inserted <= ?' => $date,
    'notified' => 0,
    'promoted IS NULL'
]);

foreach ($expired as $exp) {
    $exp->update(['notified' => 1]);
    $mailer->sendEmail($exp->user->email, 23660114, [ 'dummy' => 'value' ]);
}