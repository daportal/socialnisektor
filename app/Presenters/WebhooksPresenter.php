<?php

namespace App\Presenters;

use Nette\Application\Responses\TextResponse;

final class WebhooksPresenter extends BasePresenter
{

    public function actionPayment()
    {

        $this->sendResponse(new TextResponse('OK'));
    }

}