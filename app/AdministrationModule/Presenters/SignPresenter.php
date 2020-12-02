<?php

namespace App\AdministrationModule\Presenters;

use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;

final class SignPresenter extends BasePresenter
{

    public function renderIn()
    {

    }

    public function actionOut()
    {
        $this->getUser()->logout(true);
        $this->redirect('Sign:in');
    }

    protected function createComponentSignIn() : Form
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

    public function signIn(Form $form, $values) : void
    {
        try {
            $this->getUser()->setExpiration('14 days');
            $this->getUser()->login($values->username, $values->password);
            $this->getUser()->getStorage()->setAuthenticated(false);
        } catch (AuthenticationException $ex) {
            $this->flashMessage($ex->getMessage(), 'danger');
            $this->redirect('this');
        }

        $this->redirect('tfa');
    }

    protected function createComponentTfa() : Form
    {
        $form = new Form();

        $form->addText('code', 'Kód')
            ->setRequired();

        $form->addSubmit('sign', 'Přihlásit');

        $form->onSuccess[] = [$this, 'tfaSubmitted'];

        return $form;
    }

    public function tfaSubmitted(Form $form, $values)
    {
        if ($this->authenticator->checkTfa($values->code)) {
            $this->getUser()->getStorage()->setAuthenticated(true);
            $this->redirect('Dashboard:');
        } else {
            $this->flashMessage('Nesprávný kód.', 'danger');
            $this->redirect('this');
        }
    }

}