<?php

namespace App\Presenters;

use App\Models\PaymentResultException;
use App\Models\ThePay;
use Nette\Application\Responses\TextResponse;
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

}