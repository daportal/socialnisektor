<?php

namespace App\Presenters;

use App\Models\ThePay;
use Nette\Application\Responses\TextResponse;

final class WebhooksPresenter extends BasePresenter
{

    /** @var ThePay @inject */
    public $thePay;

    public function actionPayment()
    {
        $this->thePay->process($_REQUEST);

        $this->sendResponse(new TextResponse('OK'));
    }

}