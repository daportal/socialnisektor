<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Authenticator;
use App\Models\Cdn;
use App\Models\Database\Entity\ListingPlace;
use App\Models\Database\EntityManager;
use App\Models\Fakturoid;
use App\Models\Listings;
use App\Models\Mailer;
use App\Models\Notifications;
use App\Models\Recaptcha;
use App\Models\Settings;
use App\Models\Translator;
use Nette\Application\UI\Form;
use Nette\Application\UI\Presenter;
use Nette\DI\Attributes\Inject;
use Nette\Security\Passwords;

abstract class BasePresenter extends Presenter
{

    #[Inject]
    public Authenticator $authenticator;

    #[Inject]
    public Listings $listings;

    #[Inject]
    public Recaptcha $recaptcha;

    #[Inject]
    public Settings $settings;

    #[Inject]
    public Mailer $mailer;

    #[Inject]
    public Cdn $cdn;

    #[Inject]
    public Translator $translator;

    #[Inject]
    public Fakturoid $fakturoid;

    #[Inject]
    public EntityManager $entityManager;

    #[Inject]
    public Passwords $passwords;

    #[Inject]
    public Notifications $notifications;

    public function beforeRender()
    {
        parent::beforeRender();

        $this->template->setTranslator($this->translator);
        $this->template->version = '3.5';
        $this->template->websiteName = $this->settings['websiteName'];
        $this->template->websiteEmail = $this->settings['websiteEmail'];
        $this->template->recaptchaSitekey = $this->settings['recaptchaSiteKey'];
        $this->template->active = '';

        $latte = $this->template->getLatte();
        $this->cdn->injectMacros($latte);

        $this->template->pushEnabled = false;
        $this->template->pushNotifications = $this->getSession('push')->state;
    }

    public function handleSaveToken(): void
    {
        $this->getSession('push')->state = 1;
        $this->notifications->saveNotificationsToken($this->getRequest()->getPost('token'), null);
        $this->sendJson([]);
    }

    public function handleDeleteToken(): void
    {
        $this->notifications->deleteNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson([]);
    }

    public function handleCheckToken(): void
    {
        $result = $this->notifications->checkNotificationsToken($this->getRequest()->getPost('token'));
        $this->sendJson(['status' => $result]);
    }

    public function handleDenyToken(): void
    {
        $this->getSession('push')->state = -1;
    }

    public function handleResendVerify(): void
    {
        $token = $this->authenticator->createVerification($this->getUser()->getId());
        $this->mailer->sendEmail($this->getUser()->getIdentity()->email, intval($this->settings['verificationEmail']), ['token' => $token]);

        $this->flashMessage('Ověřovací e-mail byl odeslán na Vaši adresu, zkontrolujte prosím svou schránku.', 'success');
        $this->redirect('this');
    }

    protected function createComponentNewsletterForm() : Form
    {
        $form = new Form();

        $form->addHidden('region');

        $form->addText('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Váš email')
            ->setRequired('Musíte vyplnít Váš email.')
            ->addRule(Form::EMAIL, 'Musíte vyplnit platnou emailovou adresu.');

        $form->addCheckboxList('districts', 'Kraje', ListingPlace::toArray());

        $form->addSubmit('save');

        $form->onSuccess[] = [$this, 'newsletterSubmitted'];
        return $form;
    }

    public function newsletterSubmitted(Form $form, $values) : void
    {
        $this->mailchimp->addContact($values->email, $values->region);

        $this->template->formSuccess = true;
        $this->redrawControl('newsletterForm');
    }

}
