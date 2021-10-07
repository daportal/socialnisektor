<?php

namespace App\Models;

use Nette\SmartObject;
use Postmark\Models\PostmarkAttachment;
use Postmark\PostmarkClient;
use Tracy\Debugger;
use Tracy\ILogger;

final class Mailer
{

    use SmartObject;

    /** @var PostmarkClient */
    private PostmarkClient $client;

    public function __construct(private Settings $settings)
    {
        $this->client = new PostmarkClient($settings['postmarkKey']);
    }

    public function sendEmail(string $to, int|string $templateId, array $data, ?PostmarkAttachment $att = null, ?string $replyTo = null) : void
    {
        $attachments = [];

        if ($att) {
            $attachments[] = $att;
        }

        try {
            $result = $this->client->sendEmailWithTemplate(
                $this->settings['websiteEmail'],
                $to,
                $templateId,
                $data,
                true,
                null,
                true,
                $replyTo,
                null,
                null,
                null,
                $attachments
            );
        } catch (\Exception $ex) {
            Debugger::log($ex->getMessage(), ILogger::ERROR);
        }
    }

}