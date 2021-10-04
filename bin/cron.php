<?php

require __DIR__ . '/../vendor/autoload.php';

$container = \App\Bootstrap::boot()
    ->createContainer();

\Tracy\Debugger::enable('production', __DIR__ . '/../log', null);

$database = $container->getByType('Nette\Database\Context');
$mailer = $container->getByType('App\Models\Mailer');
$juristic = $container->getByType('App\Models\Scrapers\Juristic');

$date = new \Nette\Utils\DateTime();
$date->sub(new \DateInterval('P10D'));

$expired = $database->table('listings')->where([
    'inserted <= ?' => $date,
    'notified' => 0,
    'promoted IS NULL',
    'scraped IS NULL'
]);

foreach ($expired as $exp) {
    $database->table('listings')->get($exp->id)->update(['notified' => 1]);
    $mailer->sendEmail($exp->user->email, 23660114, [ 'id' => $exp->id ]);
}

$time = new \Nette\Utils\DateTime();

if (intval($time->format('H')) > 9 && intval($time->format('H')) < 17) {
    $juristic->scrape();
}