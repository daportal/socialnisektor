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

    /** @var Mailer @inject */
    public $mailer;

    /** @var Cdn @inject */
    public $cdn;

    /** @var Translator @inject */
    public $translator;

    /** @var Fakturoid @inject */
    public $fakturoid;

    public function beforeRender()
    {
        parent::beforeRender();

        $this->template->setTranslator($this->translator);
        $this->template->version = '2.7';
        $this->template->websiteName = $this->settings['websiteName'];
        $this->template->websiteEmail = $this->settings['websiteEmail'];
        $this->template->recaptchaSitekey = $this->settings['recaptchaSiteKey'];
        $this->template->active = '';

        $latte = $this->template->getLatte();
        $this->cdn->injectMacros($latte);

        if ($this->getUser()->isLoggedIn() && $this->getUser()->getIdentity()->paid != 0 && $this->getUser()->getIdentity()->expiration <= new DateTime()) {
            $identity = $this->authenticator->updateUser($this->getUser()->getId(), ArrayHash::from(['paid' => 0]));
            $this->getUser()->login($identity);
        }
    }

    public function handleSaveToken()
    {
        $this->authenticator->saveNotificationsToken($this->getRequest()->getPost('token'), null);
        $this->sendJson([]);
    }

    public function handleDeleteToken()
    {
        $this->authenticator->deleteNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson([]);
    }

    public function handleCheckToken()
    {
        $result = $this->authenticator->checkNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson(['status' => $result]);
    }

    public function handleResendVerify()
    {
        $token = $this->authenticator->createVerification($this->getUser()->getId());

        $this->mailer->sendEmail($this->getUser()->getIdentity()->email, intval($this->settings['verificationEmail']), ['token' => $token]);

        $this->redirect('this');
    }

}