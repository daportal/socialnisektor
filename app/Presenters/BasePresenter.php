<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Authenticator;
use App\Models\Listings;
use App\Models\Recaptcha;
use App\Models\Settings;
use Nette\Application\UI\Presenter;

abstract class BasePresenter extends Presenter
{

    /** @var Authenticator @inject */
    public $authenticator;

    /** @var Listings @inject */
    public $listings;

    /** @var Recaptcha @inject */
    public $recaptcha;

    /** @var Settings @inject */
    public $settings;

    public function beforeRender()
    {
        parent::beforeRender();

        $this->template->websiteName = $this->settings['websiteName'];
        $this->template->recaptchaSitekey = $this->context->getParameters()['recaptcha']['siteKey'];
    }

}