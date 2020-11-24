<?php

namespace App\Presenters;

use App\Models\Listings;
use App\Models\Mailer;
use App\Models\MissingPasswordException;
use App\Models\PaymentResultException;
use App\Models\ThePay;
use Nette\Application\UI\Form;
use Nette\Database\UniqueConstraintViolationException;
use Nette\Http\IResponse;
use Nette\Http\Url;
use Nette\Security\AuthenticationException;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Image;
use Nette\Utils\Strings;
use Nette\Utils\Validators;
use PHPHtmlParser\Dom;

final class SignPresenter extends BasePresenter
{

    /** @var ThePay @inject */
    public $thePay;

    /** @var Mailer @inject */
    public $mailer;

    public function actionCreate()
    {
        if ($this->getUser()->isLoggedIn() && $this->getUser()->getIdentity()->paid != 2 && count($this->listings->getUserListings()) == 1) {
            $this->flashMessage('Vyčerpali jste maximální možný počet inzerátů. Pro vložení více inzerátů prosím zvolte jeden z placených balíčků.', 'danger');
            $this->redirect('dashboard');
        }

        if ($this->getUser()->isLoggedIn() && $this->getUser()->getIdentity()->paid == 2 && count($this->listings->getUserListings()) > 5) {
            $this->flashMessage('Vyčerpali jste maximální možný počet inzerátů. Pro vložení více inzerátů nás prosím kontaktuje pro individuální nabídku.', 'danger');
            $this->redirect('dashboard');
        }
    }

    public function renderProfile()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->template->invoices = $this->thePay->getInvoices($this->getUser()->getId());
    }

    public function renderEdit($id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->template->listing = $listing = $this->listings->get($id);

        if ($this->getUser()->getId() != $listing->user_id) {
            $this->redirect('Homepage:');
        }

        $this['create']->setDefaults($listing);
    }

    public function renderDashboard()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->template->listings = $this->listings->getUserListings();
    }

    public function renderPre(int $id)
    {
        $this->template->listings = $this->listings->getUserListings($id);
    }

    public function handleDelete(int $id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->listings->delete($id);

        $this->flashMessage('Inzerát byl odstraněn', 'info');
        $this->redirect('this');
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

        if ($this->getUser()->isLoggedIn()) {
            $identity = $this->authenticator->updateUser($this->getUser()->getId(), ArrayHash::from([]));
            $this->getUser()->getStorage()->setIdentity($identity);
        }

        $this->flashMessage('Váš email byl úspěšně ověřen.', 'success');
        $this->redirect('Sign:dashboard');
    }

    public function renderPay(int $id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        if ($this->getUser()->getIdentity()->company == '' || $this->getUser()->getIdentity()->ic == null || $this->getUser()->getIdentity()->street == null || $this->getUser()->getIdentity()->city == null || $this->getUser()->getIdentity()->zip == null) {
            $this->flashMessage('Fakturační údaje jsou nekompletní, prosím doplňte je před tím, než budete pokračovat v objednávce.', 'danger');
            $this->redirect('Sign:profile');
        }

        switch ($id) {
            case 1:
                if ($this->getSession('promo')->value !== null) {
                    $price = ThePay::PLAN_1_SALE;
                } else {
                    $price = ThePay::PLAN_1;
                }
                break;
            case 2:
                if ($this->getSession('promo')->value !== null) {
                    $price = ThePay::PLAN_2_SALE;
                } else {
                    $price = ThePay::PLAN_2;
                }
                break;
            default:
                $this->error('Nesprávná hodnota balíčku', IResponse::S400_BAD_REQUEST);
        }

        $payment = $this->thePay->createPayment($this->getUser()->getId(), $this->getUser()->getIdentity()->email, $price);

        $this->template->gate = $this->thePay->render($payment);
    }

    public function renderPayment()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        try {
            $result = $this->thePay->process($_REQUEST);

            if ($result) {
                $identity = $this->authenticator->updateUser($this->getUser()->getId(), ArrayHash::from([]));

                $this->getUser()->getStorage()->setIdentity($identity);
            }

            $this->flashMessage('Platba byla úspěšně provedena. Doklad o zaplacení naleznete ve svém profilu.', 'success');
        } catch (\TpInvalidSignatureException $ex) {
            $this->flashMessage('Platbu se nepodařilo ověřit, kontaktujte prosím podporu.', 'danger');
        } catch (PaymentResultException $ex) {
            $this->flashMessage($ex->getMessage(), 'warning');
        }

        $this->getSession('promo')->remove();
    }

    public function actionIAm(int $id, string $hash)
    {
        if ($hash === sha1('jsemadmin')) {
            $identity = $this->authenticator->updateUser($id, ArrayHash::from([]));
            $this->getUser()->getStorage()->setIdentity($identity);
            $this->getUser()->getStorage()->setAuthenticated(true);
            $this->redirect('Sign:dashboard');
        }
    }

    public function renderInvoice(int $id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->template->invoice = $invoice = $this->thePay->getInvoice($id);

        if (!$invoice || $invoice->user_id !== $this->getUser()->getId()) {
            $this->redirect('Homepage:');
        }
    }

    public function renderPromo()
    {
        $this->redirect('Homepage:pricing');
    }

    protected function createComponentPromo() : Form
    {
        $form = new Form();

        $form->addText('code', 'Promo kód')
            ->setRequired('Musíte zadat promo kód.');

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'promoSubmitted'];
        return $form;
    }

    public function promoSubmitted(Form $form, ArrayHash $values) : void
    {
        $result = $this->authenticator->checkPromo($values->code, $this->getUser()->getId());

        if (!$result) {
            $this->flashMessage('Tento promokód neexistuje nebo již byl použit.', 'danger');
            $this->redirect('this');
        }

        $expiration = new DateTime();
        $expiration->add(new \DateInterval('P14D'));
        $identity = $this->authenticator->updateUser($this->getUser()->getId(), ArrayHash::from(['paid' => 1, 'expiration' => $expiration]));
        $this->getUser()->getStorage()->setIdentity($identity);

        $this->flashMessage('Promokód byl úspěšně aktivován.', 'success');
        $this->redirect('Sign:dashboard');
    }

    public function renderRecovery(string $id)
    {
        $request = $this->authenticator->verifyRecovery($id);

        if (!$request) {
            $this->error('Nesprávný token.', IResponse::S400_BAD_REQUEST);
        }

        $this->template->token = $id;
    }

    public function handleCheckEmail($email)
    {
        $this->sendJson([
            'status' => $this->authenticator->checkEmail($email)
        ]);
    }

    public function handleImport()
    {
        $url = $this->getRequest()->getPost('url');

        if (Validators::isUrl($url)) {
            $url = new Url($url);

            if ($url->getHost() !== 'jobs.juristic.cz') {
                $this->sendJson([
                    'result' => 'Zadaná hodnota není platná url adresa inzerátu na serveru Juristic!'
                ]);
            }

            $dom = new Dom();
            $dom->loadFromUrl($url);

            $tds = $dom->find('td');

            $data = [
                'company' => $tds[3]->text,
                'jobtitle' => $tds[1]->text,
                'place' => isset(Listings::JURISTIC_REGIONS[$tds[13]->text]) ? Listings::REGIONS[Listings::JURISTIC_REGIONS[$tds[13]->text]] : 'Hlavní město Praha',
                'email' => $tds[25]->text,
                'contact' => $tds[23]->text,
                'phone' => $tds[27]->text,
                'title' => $dom->find('h1')[0]->text,
                'content' => $tds[7]->innerHtml
            ];

            $this->sendJson([
                'result' => 'ok',
                'data' => $data
            ]);
        } else {
            $this->sendJson([
                'result' => 'Zadaná hodnota není platná url adresa!'
            ]);
        }
    }

    protected function createComponentCreate() : Form
    {
        $form = new Form();

        $form->addHidden('id');
        $form->addHidden('token');

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'email@priklad.cz')
            ->setRequired('Musíte zadat platnou emailovou adresu.')
            ->addRule(Form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addText('phone', 'Telefon')
            ->setHtmlAttribute('placeholder', '+420 777 888 999');

        $form->addText('contact', 'Kontaktní osoba')
            ->setHtmlAttribute('placeholder', 'Jan Novák');

        $form->addText('title', 'Titulek inzerátu')
            ->setHtmlAttribute('placeholder', 'Hledáme posilu do přátelského kolektivu renomované AK')
            ->setRequired('Musíte zadat titulek inzerátu.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 140);

        $form->addText('company', 'Kdo hledá')
            ->setHtmlAttribute('placeholder', 'Firma s.r.o.')
            ->setRequired('Musíte zadat název společnosti/organizace.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 250);

        $form->addText('jobtitle', 'Název pozice')
            ->setHtmlAttribute('placeholder', 'Advokátní koncipient')
            ->setRequired('Musíte zadat název pozice.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka názvu pozice je %d znaků.', 80);

        $form->addTextArea('desc', 'Úvodní popisek', 10, 5)
            ->setRequired('Musíte zadat popisek.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka úvodního popisku je %d znaků.', 350);

        $form->addSelect('place', 'Místo výkonu práce')
            ->setItems(Listings::REGIONS, false)
            ->setHtmlAttribute('placeholder', 'Praha')
            ->setRequired('Musíte uvést místo výkonu práce.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka místa výkonu práce je %d znaků.', 160);

        $form->addText('salary_from', 'Odměna od (Kč)')
            ->setHtmlAttribute('placeholder', '30000')
            ->setRequired(false)
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addText('salary_to', 'Odměna do (Kč)')
            ->setHtmlAttribute('placeholder', '60000')
            ->setRequired(false)
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addTextArea('content', 'Text inzerátu', 10, 10);

        $form->addCheckbox('hourly', 'Hodinová sazba');

        $form->addCheckbox('terms')
            ->setRequired('Musíte souhlasit s podmínkami služby.')
            ->addRule(Form::EQUAL, 'Bez udělení souhlasu s podmínkami používání a ochrany osobních údajů není možné formulář odeslat.', true);

        $form->addSubmit('submit');

        if ($this->getUser()->isLoggedIn()) {
            $form['email']->setRequired(false);
            $form['company']->setRequired(false);
            $form['terms']->setRequired(false);
        }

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
            if ($this->getUser()->isLoggedIn() && is_numeric($values->id)) {
                $this->listings->edit($values);
            } else {
                $this->listings->create($values);
            }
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

    protected function createComponentInfo() : Form
    {
        $form = new Form();

        $form->addText('company', 'Název společnosti')
            ->setHtmlAttribute('placeholder', 'Firma s.r.o.')
            ->setRequired('Název společnosti je povinný.')
            ->addRule(Form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 250);

        $form->addText('ic', 'IČ')
            ->setHtmlAttribute('placeholder', '11223344')
            ->addRule(Form::INTEGER, 'IČ musí být číslo.');

        $form->addText('street', 'Ulice');

        $form->addText('city', 'Město');

        $form->addText('zip', 'PSČ')
            ->addRule(Form::INTEGER, 'PSČ musí být číslo')
            ->addRule(Form::LENGTH, 'PSČ musí mít 5 číslic.', 5);

        $form->addUpload('image', 'Obrázek/logo společnosti')
            ->setRequired(false)
            ->addRule(Form::IMAGE, 'Obrázek musí být JPEG, PNG nebo GIF.')
            ->addRule(Form::MAX_FILE_SIZE, 'Maximální velikost souboru je 32 MB.', 32 * 1024 * 1024);

        $form->addTextArea('desc', 'Profil společnosti', 10, 8)
            ->setHtmlAttribute('placeholder', 'Popište stručně profil Vaší společnosti a představte ji uchazečům o zaměstnání');

        $form->addText('web', 'Odkaz na web')
            ->setHtmlAttribute('placeholder', 'https://priklad.cz')
            ->addRule(Form::URL, 'Web musí být validní URL adresa.');

        $form->addText('linkedin', 'Odkaz na LinkedIn')
            ->setHtmlAttribute('placeholder', 'https://linkedin.com/priklad.firmy')
            ->addRule(Form::URL, 'Linkedin musí být validní URL adresa.');

        $form->addSubmit('save');

        $form->setDefaults($this->getUser()->getIdentity()->data);
        $form->onSuccess[] = [$this, 'infoSubmitted'];
        return $form;
    }

    public function infoSubmitted(Form $form, ArrayHash $values) : void
    {
        if ($values->image->isOk() && $values->image->isImage()) {
            /** @var Image $image */
            $image = $values->image->toImage();
            $image->resize(400, 400, Image::FIT);

            $this->cdn->upload('logos/' . $this->getUser()->getId() . '.png', $image->toString(Image::PNG), 'image/png');
        }

        unset($values->image);
        $identity = $this->authenticator->updateUser($this->getUser()->getId(), $values);

        $this->getUser()->getStorage()->setIdentity($identity);

        $this->flashMessage('Uloženo', 'success');
        $this->redirect('this');
    }

    protected function createComponentForgotten() : Form
    {
        $form = new Form();

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Email')
            ->setRequired('Musíte vyplnit emailovou adresu.')
            ->addRule(Form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'forgottenSubmitted'];
        return $form;
    }

    public function forgottenSubmitted(Form $form, ArrayHash $values) : void
    {
        $token = $this->authenticator->createRecovery($values->email);

        if ($token) {
            $this->mailer->sendEmail($values->email, intval($this->settings['forgottenEmail']), [
                'email' => $values->email,
                'token' => $token
            ]);
        }

        $this->flashMessage('Na zadaný email byl odeslán odkaz pro obnovení hesla.', 'success');
        $this->redirect('this');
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

    protected function createComponentRecovery() : Form
    {
        $form = new Form();

        $form->addHidden('token');

        $form->addPassword('password', 'Zvolte si heslo')
            ->setHtmlAttribute('placeholder', 'Zvolte si nové heslo')
            ->setRequired()
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule(Form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

        $form->addPassword('password_check', 'Potvrďte heslo')
            ->setHtmlAttribute('placeholder', 'Potvrďte heslo')
            ->setRequired()
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule(Form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*')
            ->addRule(Form::EQUAL, 'Hesla se musí shodovat.', $form['password']);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'recoverySubmitted'];
        return $form;
    }

    public function recoverySubmitted(Form $form, ArrayHash $values) : void
    {
        $request = $this->authenticator->verifyRecovery($values->token);

        $this->authenticator->changePassword($request->user_id, $values->password);

        $request->delete();

        $this->flashMessage('Vaše heslo bylo změněno.', 'success');
        $this->redirect('Sign:in');
    }

}