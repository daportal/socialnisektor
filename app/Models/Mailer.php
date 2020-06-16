<?php

namespace App\Models;

use Nette\SmartObject;
use Postmark\PostmarkClient;
use Tracy\Debugger;
use Tracy\ILogger;

final class Mailer
{

    use SmartObject;

    /** @var Settings */
    private $settings;

    /** @var PostmarkClient */
    private $client;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
        $this->client = new PostmarkClient($settings['postmarkKey']);
    }

    public function sendEmail(string $to, int $templateId, array $data) : void
    {
        try {
            $result = $this->client->sendEmailWithTemplate(
                $this->settings['websiteEmail'],
                $to,
                $templateId,
                $data
            );
        } catch (\Exception $ex) {
            Debugger::log($ex->getMessage(), ILogger::ERROR);
        }
    }

}