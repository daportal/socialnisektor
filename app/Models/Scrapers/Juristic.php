<?php

namespace App\Models\Scrapers;

use App\Models\Listings;
use App\Models\Mailer;
use Nette\Http\Url;
use Nette\SmartObject;
use Nette\Utils\DateTime;
use PHPHtmlParser\Dom;
use Postmark\Models\PostmarkAttachment;
use Spatie\IcalendarGenerator\Components\Event;
use Tracy\Debugger;
use Tracy\ILogger;

final class Juristic
{
    use SmartObject;

    const LIST_URL = 'http://jobs.juristic.cz/JobsOverview.action';

    public function __construct(private Listings $listings, private Mailer $mailer) { }

    public function scrape()
    {
        $dom = new Dom();
        $dom->loadFromUrl(self::LIST_URL);

        $trs = $dom->find('table.ui.table tbody tr');

        foreach ($trs as $tr) {
            $tds = $tr->find('td');

            $url = 'http://jobs.juristic.cz' . $tds[0]->find('a')->getAttribute('href');

            $id = preg_replace('/(.*)recordId=/', '', $url);

            if ($this->listings->checkJuristicId($id)) {
                $url = preg_replace('/\;jsessionid\=[a-zA-z0-9]*/', '', $url);
                $url = str_replace('&amp;', '&', $url);

                try {
                    $data = $this->extract($url);

                    $listing = $this->listings->createFromScrape($data);

                    if ($listing) {
                        $now = new DateTime();
                        $now->setTime(10, 0);

                        $event = Event::create()
                            ->name('Potvrzení vložení inzerátu')
                            ->description('Vložit inzerát na PrávníPozice.cz')
                            ->organizer('info@pravnipozice.cz', 'PrávníPozice.cz')
                            ->attendee($listing->user->email)
                            ->startsAt($now->add(new \DateInterval('P3D')))
                            ->endsAt($now->add(new \DateInterval('PT10M')));

                        $this->mailer->sendEmail($listing->user->email, 25203059, [
                            'token' => $listing->token
                        ], [PostmarkAttachment::fromRawData($event->toString(), 'pozvanka.ics', 'text/calendar')]);
                    }
                } catch (\Exception $ex) {
                    Debugger::log($ex->getMessage(), ILogger::ERROR);
                }
            }
        }
    }

    public function extract(Url|string $url) : array
    {
        $dom = new Dom();
        $dom->loadFromUrl($url);

        $tds = $dom->find('td');

        return [
            'company' => $tds[3]?->text,
            'jobtitle' => $tds[1]?->text,
            'place' => $tds[13] && isset(Listings::JURISTIC_REGIONS[$tds[13]->text]) ? Listings::REGIONS[Listings::JURISTIC_REGIONS[$tds[13]->text]] : 'Hlavní město Praha',
            'email' => $tds[25]?->text,
            'contact' => $tds[23]?->text,
            'phone' => $tds[27]?->text,
            'title' => $dom->find('h1')[0]->text,
            'content' => $tds[7]?->innerHtml
        ];
    }

}