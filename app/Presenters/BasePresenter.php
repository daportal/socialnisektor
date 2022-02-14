<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Authenticator;
use App\Models\Cdn;
use App\Models\Fakturoid;
use App\Models\Listings;
use App\Models\Mailer;
use App\Models\Recaptcha;
use App\Models\Settings;
use App\Models\Translator;
use Nette\Application\UI\Presenter;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Tracy\Debugger;
use Unleash\Client\Unleash;

abstract class BasePresenter extends Presenter
{

    /** @var Authenticator @inject */
    public Authenticator $authenticator;

    /** @var Listings @inject */
    public Listings $listings;

    /** @var Recaptcha @inject */
    public Recaptcha $recaptcha;

    /** @var Settings @inject */
    public Settings $settings;

    /** @var Mailer @inject */
    public Mailer $mailer;

    /** @var Cdn @inject */
    public Cdn $cdn;

    /** @var Translator @inject */
    public Translator $translator;

    /** @var Fakturoid @inject */
    public Fakturoid $fakturoid;

    /** @var Unleash @inject */
    public Unleash $unleash;

    public function beforeRender()
    {
        parent::beforeRender();

        $this->template->setTranslator($this->translator);
        $this->template->version = '3.4';
        $this->template->websiteName = $this->settings['websiteName'];
        $this->template->websiteEmail = $this->settings['websiteEmail'];
        $this->template->recaptchaSitekey = $this->settings['recaptchaSiteKey'];
        $this->template->active = '';

        $latte = $this->template->getLatte();
        $this->cdn->injectMacros($latte);

        $this->template->pushEnabled = $this->unleash->isEnabled('push-notifications');
        $this->template->pushNotifications = $this->getSession('push')->state;

        if ($this->getUser()->isLoggedIn() && $this->getUser()->getIdentity()->paid != 0 && $this->getUser()->getIdentity()->expiration <= new DateTime()) {
            $identity = $this->authenticator->updateUser($this->getUser()->getId(), ArrayHash::from(['paid' => 0]));
            $this->getUser()->login($identity);
        }
    }

    public function handleSaveToken() : void
    {
        $this->getSession('push')->state = 1;
        $this->authenticator->saveNotificationsToken($this->getRequest()->getPost('token'), null);
        $this->sendJson([]);
    }

    public function handleDeleteToken() : void
    {
        $this->authenticator->deleteNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson([]);
    }

    public function handleCheckToken() : void
    {
        $result = $this->authenticator->checkNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson(['status' => $result]);
    }

    public function handleDenyToken() : void
    {
        $this->getSession('push')->state = -1;
    }

    public function handleResendVerify() : void
    {
        $token = $this->authenticator->createVerification($this->getUser()->getId());

        $this->mailer->sendEmail($this->getUser()->getIdentity()->email, intval($this->settings['verificationEmail']), ['token' => $token]);

        $this->redirect('this');
    }

}