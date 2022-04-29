<?php

namespace App\AdministrationModule\Presenters;

use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;
use Nette\Utils\ArrayHash;

final class SignPresenter extends BasePresenter
{

    public function actionOut()
    {
        $this->getUser()->logout(true);
        $this->redirect('Sign:in');
    }

    protected function createComponentSignIn(): Form
    {
        $form = new Form();

        $form->addText('username', 'Uživatelské jméno')
            ->setRequired();

        $form->addPassword('password', 'Heslo')
            ->setRequired();

        $form->addSubmit('sign', 'Přihlásit');

        $form->onSuccess[] = [$this, 'signIn'];
        return $form;
    }

    public function signIn(Form $form, ArrayHash $values): void
    {
        try {
            $this->getUser()->setExpiration('14 days');
            $this->getUser()->login($values->username, $values->password);
            $this->getSession('tfa')->user_id = $this->getUser()->getId();
            $this->getUser()->getStorage()->clearAuthentication(false);
        } catch (AuthenticationException $ex) {
            $this->flashMessage($ex->getMessage(), 'danger');
            $this->redirect('this');
        }

        $this->redirect('tfa');
    }

    protected function createComponentTfa(): Form
    {
        $form = new Form();

        $form->addText('code', 'Kód')
            ->setRequired();

        $form->addSubmit('sign', 'Přihlásit');

        $form->onSuccess[] = [$this, 'tfaSubmitted'];

        return $form;
    }

    public function tfaSubmitted(Form $form, ArrayHash $values): void
    {
        $user = $this->getSession('tfa')->user_id;

        if ($this->authenticator->checkTfa($values->code)) {
            $identity = $this->authenticator->getIdentity($user);
            $this->getUser()->login($identity);
            $this->redirect('Dashboard:');
        } else {
            $this->flashMessage('Nesprávný kód.', 'danger');
            $this->redirect('this');
        }
    }

}