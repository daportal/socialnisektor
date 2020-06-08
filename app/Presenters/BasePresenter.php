<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Authenticator;
use Nette\Application\UI\Presenter;

abstract class BasePresenter extends Presenter
{

    /** @var Authenticator @inject */
    public $authenticator;

    public function beforeRender()
    {
        parent::beforeRender();

        $this->template->websiteName = 'PrávníPozice.cz';
    }

}