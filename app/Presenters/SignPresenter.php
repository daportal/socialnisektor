<?php

namespace App\Presenters;

use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;
use Nette\Utils\ArrayHash;

final class SignPresenter extends BasePresenter
{

    public function renderIn()
    {

    }

    public function actionOut()
    {
        $this->getUser()->logout(true);
        $this->redirect('Homepage:');
    }

    protected function createComponentSignIn() : Form
    {
        $form = new Form();

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Email')
            ->setRequired()
            ->addRule(Form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addPassword('password', 'Heslo')
            ->setHtmlAttribute('placeholder', 'Heslo')
            ->setRequired()
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule(Form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'signInSubmitted'];
        return $form;
    }

    public function signInSubmitted(Form $form, ArrayHash $values) : void
    {
        try {
            $this->getUser()->login($values->email, $values->password);
            $this->getUser()->setExpiration('14 days');
        } catch (AuthenticationException $ex) {
            $this->flashMessage('Zadané přihlašovací údaje nejsou správné.', 'danger');
            $this->redirect('this');
        }

        $this->redirect('Sign:dashboard');
    }

}