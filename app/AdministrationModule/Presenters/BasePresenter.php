<?php

namespace App\AdministrationModule\Presenters;

use App\Models\AdminAuthenticator;
use App\Models\Cdn;
use App\Models\Settings;
use Nette\Application\UI\Presenter;

abstract class BasePresenter extends Presenter
{

    /** @var AdminAuthenticator @inject */
    public AdminAuthenticator $authenticator;

    /** @var Cdn @inject */
    public Cdn $cdn;

    /** @var Settings @inject */
    public Settings $settings;

    public function checkRequirements($element): void
    {
        $user = $this->getUser();
        $user->getStorage()->setNamespace('admin');
        $user->setAuthenticator($this->authenticator);

        parent::checkRequirements($element);
    }

    public function beforeRender()
    {
        $latte = $this->template->getLatte();
        $this->cdn->injectMacros($latte);

        $this->template->version = '2.3';
        $this->template->websiteName = $this->settings['websiteName'];
        $this->template->websiteEmail = $this->settings['websiteEmail'];

        parent::beforeRender();
    }

}