<?php

namespace App\Presenters;

use App\Models\PaymentResultException;
use App\Models\ThePay;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use GDText\Box;
use GDText\Color;
use Nette\Application\Responses\TextResponse;
use Nette\Utils\Image;
use Tracy\Debugger;
use Tracy\ILogger;

final class WebhooksPresenter extends BasePresenter
{

    /** @var ThePay @inject */
    public ThePay $thePay;

    public function actionPayment()
    {
        try {
            $this->thePay->process($_REQUEST);
        } catch (\TpInvalidSignatureException $ex) {
            Debugger::log($ex->getMessage(), ILogger::CRITICAL);
        } catch (PaymentResultException $ex) {

        }

        $this->sendResponse(new TextResponse('OK'));
    }

    public function actionImage(int $id, int $type = 1)
    {
        $listing = $this->listings->get($id);

        $template = Image::fromFile('img/template.png');

        $template->ttfText(32, 0, 769, 944, $template->colorAllocate(255, 255, 255), 'webfonts/Nunito-Bold.ttf', strval($id));

        $resource = $template->getImageResource();

        switch ($type) {
            case 1:
                $box = new Box($resource);
                $box->setFontFace('webfonts/Nunito-Bold.ttf');
                $box->setFontColor(new Color(255, 255, 255));
                $box->setFontSize(75);
                $box->setBox(117, 106, 845, 195);
                $box->setTextAlign('center', 'top');
                $box->draw($listing->user->company);

                $box = new Box($resource);
                $box->setFontFace('webfonts/Nunito-Regular.ttf');
                $box->setFontColor(new Color(255, 255, 255));
                $box->setFontSize(70);
                $box->setBox(40, 0, 1000, 1040);
                $box->setTextAlign('center', 'center');
                $box->draw($listing->title);
                break;
            case 2:
                $box = new Box($resource);
                $box->setFontFace('webfonts/Nunito-Bold.ttf');
                $box->setFontColor(new Color(255, 255, 255));
                $box->setFontSize(50);
                $box->setBox(40, 60, 1000, 1020);
                $box->setTextAlign('center', 'top');
                $box->draw($listing->title);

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

                $template->place($qr,'50%',250);
                break;
        }

        $template->send();
        exit();
    }

}