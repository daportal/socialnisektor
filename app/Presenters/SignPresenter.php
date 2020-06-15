<?php

namespace App\Presenters;

use App\Models\MissingPasswordException;
use Nette\Application\UI\Form;
use Nette\Database\UniqueConstraintViolationException;
use Nette\Security\AuthenticationException;
use Nette\Utils\ArrayHash;

final class SignPresenter extends BasePresenter
{

    public function renderIn()
    {

    }

    public function actionSetup()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }
    }

    public function actionOut()
    {
        $this->getUser()->logout(true);
        $this->redirect('Homepage:');
    }

    public function actionVerify($id)
    {
        $state = $this->authenticator->verify($id);

        $this->template->state = $state;
    }

    protected function createComponentCreate() : Form
    {
        $form = new Form();

        $form->addHidden('id');
        $form->addHidden('token');

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'email@priklad.cz')
            ->setRequired()
            ->addRule(Form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addText('phone', 'Telefon')
            ->setHtmlAttribute('placeholder', '+420 777 888 999')
            ->setRequired();

        $form->addText('title', 'Titulek inzerátu')
            ->setHtmlAttribute('placeholder', 'Hledáme posilu do přátelského kolektivu renomované AK')
            ->setRequired()
            ->addRule(Form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 140);

        $form->addText('company', 'Společnost')
            ->setHtmlAttribute('placeholder', 'Firma s.r.o.')
            ->setRequired()
            ->addRule(Form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 140);

        $form->addText('jobtitle', 'Název pozice')
            ->setHtmlAttribute('placeholder', 'Advokátní koncipient')
            ->setRequired()
            ->addRule(Form::MAX_LENGTH, 'Maximální délka názvu pozice je %d znaků.', 80);

        $form->addTextArea('desc', 'Úvodní popisek', 10, 5)
            ->setRequired()
            ->addRule(Form::MAX_LENGTH, 'Maximální délka úvodního popisku je %d znaků.', 350);

        $form->addText('place', 'Místo výkonu práce')
            ->setHtmlAttribute('placeholder', 'Praha')
            ->setRequired()
            ->addRule(Form::MAX_LENGTH, 'Maximální délka místa výkonu práce je %d znaků.', 160);

        $form->addText('salary_from', 'Mzda od (Kč)')
            ->setHtmlAttribute('placeholder', '30000')
            ->setRequired()
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addText('salary_to', 'Mzda do (Kč)')
            ->setHtmlAttribute('placeholder', '60000')
            ->setRequired()
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addTextArea('content', 'Popis', 10, 10);

        $form->addCheckbox('terms')
            ->setRequired()
            ->addRule(Form::EQUAL, 'Bez udělení souhlasu s podmínkami používání a ochrany osobních údajů není možné formulář odeslat.', true);

        $form->addUpload('image', 'Obrázek/logo společnosti')
            ->setRequired(false)
            ->addRule(Form::IMAGE, 'Obrázek musí být JPEG, PNG nebo GIF.')
            ->addRule(Form::MAX_FILE_SIZE, 'Maximální velikost souboru je 32 MB.', 32 * 1024 * 1024);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'createSubmitted'];
        return $form;
    }

    public function createSubmitted(Form $form, ArrayHash $values) : void
    {
        if (!$this->recaptcha->verify($values->token)) {
            $this->flashMessage('Ověření selhalo, zkuste prosím odeslat formulář znovu.', 'danger');
            $this->redirect('this');
        }

        try {
            $this->listings->create($values);
        } catch (UniqueConstraintViolationException $ex) {
            $this->flashMessage('Tento email je již přiřazen k uživatelskému účtu, pro vytvoření nového inzerátu se prosím přihlašte.', 'danger');
            $this->redirect('this');
        } catch (MissingPasswordException $ex) {
            $this->redirect('Sign:setup');
        }

        $this->redirect('Sign:dashboard');
    }

    protected function createComponentSetup() : Form
    {
        $form = new Form();

        $form->addPassword('password', 'Zvolte si heslo')
            ->setRequired()
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule(Form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

        $form->addPassword('password_check', 'Potvrďte heslo')
            ->setRequired()
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule(Form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*')
            ->addRule(Form::EQUAL, 'Hesla se musí shodovat.', $form['password']);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'setupSubmitted'];
        return $form;
    }

    public function setupSubmitted(Form $form, ArrayHash $values) : void
    {
        $this->authenticator->changePassword($this->getUser()->getId(), $values->password);

        $this->redirect('Sign:dashboard');
    }

    protected function createComponentSignIn() : Form
    {
        $form = new Form();

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Email')
            ->setRequired('Musíte vyplnit emailovou adresu.')
            ->addRule(Form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addPassword('password', 'Heslo')
            ->setHtmlAttribute('placeholder', 'Heslo')
            ->setRequired('Musíte vyplnit heslo.')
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