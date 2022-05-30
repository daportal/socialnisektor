<?php

declare(strict_types = 1);

namespace App\Presenters;

use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\Office;
use App\Models\GoogleMaps;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use GDText\Box;
use GDText\Color;
use League\Csv\Writer;
use Nette\Application\Responses\FileResponse;
use Nette\Application\Responses\TextResponse;
use Nette\DI\Attributes\Inject;
use Nette\Http\IResponse;
use Nette\Http\Response;
use Nette\Utils\Image;
use Nette\Utils\Strings;
use Throwable;

final class WebhooksPresenter extends BasePresenter
{

    #[Inject]
    public GoogleMaps $googleMaps;

    public function actionImage(int $id, int $type = 1)
    {
        try {
            /** @var Listing $listing */
            $listing = $this->entityManager->getListingsRepository()->find($id);

            $template = Image::fromFile('img/template.png');
            $template->ttfText(
                32,
                0,
                769,
                944,
                $template->colorAllocate(255, 255, 255),
                'webfonts/Nunito-Bold.ttf',
                strval($id)
            );

            $resource = $template->getImageResource();

            switch ($type) {
                case 1:
                    $box = new Box($resource);
                    $box->setFontFace('webfonts/Nunito-Bold.ttf');
                    $box->setFontColor(new Color(255, 255, 255));
                    $box->setFontSize(75);
                    $box->setBox(117, 106, 845, 195);
                    $box->setTextAlign('center', 'top');
                    $box->draw($listing->getSourceCompany() ?? $listing->getUser()->getCompany());

                    $box = new Box($resource);
                    $box->setFontFace('webfonts/Nunito-Regular.ttf');
                    $box->setFontColor(new Color(255, 255, 255));
                    $box->setFontSize(70);
                    $box->setBox(40, 0, 1000, 1040);
                    $box->setTextAlign('center', 'center');
                    $box->draw(Strings::trim($listing->getTitle()));

                    break;
                case 2:
                    $box = new Box($resource);
                    $box->setFontFace('webfonts/Nunito-Bold.ttf');
                    $box->setFontColor(new Color(255, 255, 255));
                    $box->setFontSize(50);
                    $box->setBox(40, 60, 1000, 1020);
                    $box->setTextAlign('center', 'top');
                    $box->draw(Strings::trim($listing->getTitle()));

                    $options = new QROptions([
                        'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                        'imageBase64' => false,
                        'eccLevel' => QRCode::ECC_H,
                        'addQuietzone' => true,
                        'scale' => 13,
                        'version' => 4,
                        'imageTransparent' => false,
                    ]);

                    $qrcode = new QRCode($options);

                    $qr = Image::fromString($qrcode->render('https://pravnipozice.cz/d/' . $id));
                    $template->place($qr, '50%', 250);

                    break;
            }

            $template->send();
        } catch (Throwable) {
            $this->error('Invalid input', IResponse::S400_BAD_REQUEST);
        }

        exit;
    }

    public function actionAccept(int $id, string $place_id)
    {
        /** @var Office $office */
        $office = $this->entityManager->getOfficeRepository()->find($id);
        $office->getGoogle()->setId($place_id);

        $detail = $this->googleMaps->getDetail($place_id);

        if (isset($detail->rating)) {
            $office->getGoogle()->setRating($detail->rating);
            $office->getGoogle()->setRatingCount($detail->user_ratings_total);
            $office->getGoogle()->setUrl($detail->url);
        }

        $this->entityManager->flush();

        $this->redirect('scrape');
    }

    public function actionDeny(int $id)
    {
        /** @var Office $office */
        $office = $this->entityManager->getOfficeRepository()->find($id);
        $office->getGoogle()->setIgnore(true);
        $this->entityManager->flush();

        $this->redirect('scrape');
    }

    public function actionScrape()
    {
        /** @var Office $office */
        $office = $this->entityManager->getOfficeRepository()->findOneBy(['form' => 's.r.o.', 'google.id' => null, 'google.ignore' => false]);

        $place = $this->googleMaps->findPlace($office->getName(), $office->getStreet(), $office->getStreetNo(), $office->getCity(), $office->getZip());

        if (count($place) > 0) {
            foreach ($place as $key => $p) {
                if ($p->name === $office->getName()) {
                    $this->redirect('accept', ['id' => $office->getId(), 'place_id' => $p->place_id]);
                }

                dump($office->getName(), $office->getStreet(), $office->getStreetNo(), $office->getCity(), $office->getZip());
                dump($place);
                echo '<a href="' . $this->link('accept', ['id' => $office->getId(), 'place_id' => $p->place_id]) . '">Accept ' . $key . '</a><br><br>';
            }
        }

        echo '<a href="' . $this->link('deny', ['id' => $office->getId()]) . '">Deny</a>';

        die;
    }

    public function actionAds()
    {
        $header = ['Job ID', 'Title', 'Final URL', 'Image URL', 'Subtitle', 'Description'];

        $csv = Writer::createFromString();
        $csv->insertOne($header);

        $date = new \DateTime();
        $date->sub(new \DateInterval('P60D'));

        $qb = $this->entityManager->createQueryBuilder();

        $qb->select('l')
            ->from(Listing::class, 'l')
            ->where($qb->expr()->gte('l.inserted', ':date'))
            ->setParameter('date', $date);

        $listings = $qb->getQuery()->getResult();

        /** @var Listing $listing */
        foreach ($listings as $listing) {
            if (!$listing->getUser()->isVerified()) {
                continue;
            }

            $csv->insertOne([
                $listing->getId(),
                Strings::truncate(Strings::firstUpper(Strings::lower(Strings::trim($listing->getTitle()))), 90),
                $this->link('//Homepage:detail', ['id' => $listing->getId(), 'slug' => $listing->getTitle()]),
                $this->link('//Webhooks:image', ['id' => $listing->getId()]),
                Strings::truncate($listing->getJobtitle() === '' ? $listing->getSourceCompany() : $listing->getJobtitle(), 90),
                Strings::truncate($listing->getDescription() === '' ? html_entity_decode(strip_tags($listing->getContent())) : $listing->getDescription(), 90)
            ]);
        }

        $csv->output('ads.csv');

        $this->sendResponse(new FileResponse('ads.csv', 'ads.csv', 'text/csv', false));
    }

}
