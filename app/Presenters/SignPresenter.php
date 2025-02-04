<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Chatwoot;
use App\Models\Database\Entity\Invoice;
use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\ListingContractType;
use App\Models\Database\Entity\ListingEducation;
use App\Models\Database\Entity\ListingJobType;
use App\Models\Database\Entity\ListingPlace;
use App\Models\Database\Entity\User;
use App\Models\Database\Entity\UserRecovery;
use App\Models\Database\Entity\UserVerification;
use App\Models\Fakturoid;
use App\Models\Listings;
use App\Models\Mailchimp;
use App\Models\Scrapers\Juristic;
use Nette\Application\UI\Form;
use Nette\Database\UniqueConstraintViolationException;
use Nette\DI\Attributes\Inject;
use Nette\Http\IResponse;
use Nette\Http\Url;
use Nette\Security\AuthenticationException;
use Nette\Utils\ArrayHash;
use Nette\Utils\Image;
use Nette\Utils\Validators;
use Tracy\Debugger;
use Tracy\ILogger;

final class SignPresenter extends BasePresenter
{

    #[Inject]
    public Mailchimp $mailchimp;

    #[Inject]
    public Juristic $juristic;

    #[Inject]
    public Chatwoot $chatwoot;

    public function renderCreate(string $type = '')
    {
        $this->template->price = Fakturoid::BASE_PRICE;

        //$this['create']['type']->setDefaultValue($type);
    }

    public function renderDelete(string $id)
    {
        $listing = $this->entityManager->getListingsRepository()->findBy(['token' => $id]);

        if (!$listing) {
            $this->error('Inzerát nenalezen');
        }

        $listing->delete();
    }

    public function renderActivate(string $id)
    {
        $listing = $this->entityManager->getListingsRepository()->findBy(['token' => $id]);

        if (!$listing) {
            $this->error('Inzerát nenalezen');
        }

        $listing->update([
            'scraped' => null
        ]);

        $this->mailchimp->addContact($listing->user->email, $listing->place, 'zamestnavatel');

        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($listing->user_id);

        $this->getUser()->login($user->toIdentity());
        $this->redirect('Sign:dashboard');
    }

    public function actionProfile()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }
    }

    public function actionSetup()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }
    }

    public function actionPromote(int $id, ?int $period = null)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->redirect('Sign:dashboard');

        $periods = [30];

        if (!$period || !in_array($period, $periods)) {
            $period = 30;
        }

        $price = (Fakturoid::BASE_PRICE - (array_search($period, $periods) * 10)) * $period;
        $listing = $this->entityManager->getListingsRepository()->find($id);

        if (!$listing || $listing->getUser()->getId() !== $this->getUser()->getId()) {
            $this->error();
        }

        $this->template->listing = $listing;
        $this->template->period = $period;
        $this->template->price = $price;
    }

    public function renderEdit($id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        try {
            /** @var Listing $listing */
            $this->template->listing = $listing = $this->entityManager->getListingsRepository()->find($id);
        } catch (\Exception $ex) {
            $this->error($ex->getMessage(), IResponse::S404_NOT_FOUND);
        }

        if ($this->getUser()->getId() != $listing->getUser()->getId()) {
            $this->redirect('Homepage:');
        }

        $this['create']->setDefaults([
            'id' => $listing->getId(),
            'type' => $listing->getType(),
            'title' => $listing->getTitle(),
            'jobtitle' => $listing->getJobtitle(),
            'desc' => $listing->getDescription(),
            'place' => $listing->getPlace()->name,
            'job_type' => $listing->getJobType()->name,
            'education' => $listing->getEducation()->name,
            'contract_type' => $listing->getContractType()->name,
            'city' => $listing->getCity(),
            'salary_from' => $listing->getSalaryFrom(),
            'salary_to' => $listing->getSalaryTo(),
            'content' => $listing->getContent(),
            'hourly' => $listing->isHourly()
        ]);
    }

    public function renderDashboard()
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $this->template->listings = $this->entityManager->getListingsRepository()->findBy(['user' => $this->getUser()->getId()]);

        $this->template->getStats = function (int $listingId) {
            return $this->entityManager->getListingsRepository()->getStats($listingId);
        };
        $this->template->get48hStats = function (int $listingId) {
            return $this->entityManager->getListingsRepository()->get48hStats($listingId);
        };
        $this->template->get3dStats = function (int $listingId) {
            return $this->entityManager->getListingsRepository()->get3dStats($listingId);
        };
        $this->template->get7dStats = function (int $listingId) {
            return $this->entityManager->getListingsRepository()->get7dStats($listingId);
        };
    }

    public function handlePayment()
    {
        $message = $this->translator->translate('Dobrý den,

váháte, jestli za inzerci platit? Pokud nevíte, dovolte mi vysvětlit, co za svoje peníze dostanete.

V současnosti je ohromný problém dostat na pohovor kvalitní uchazeče. Přes obecné weby, jako jobs.cz, slušné kandidáty nezískáte. Šance je pouze přes portál specializovaný na volné pozice v oblasti práva, jako je PravniPozice.cz. My navíc na tomhle webu sdružujeme veškeré nabídky práce v oblasti práva. Uchazeči tak nemají potřebu chodit na jiný web. Jestli tedy dává smysl zadat někam inzerát s právní pozicí, je to na náš web.

Za vaše peníze pak budeme inzerát propagovat placenou reklamou na Googlu a pomocí dalších kanálů (FB, Instagram) oslovíme prakticky všechny právníky u nás (a také koncipienty, studenty a absolventy).

Pokud chcete mít šanci získat na pohovor kvalitní uchazeče, pak ji získáte právě s naší propagací.

Pokud potřebujete cokoli vysvětlit, neváhejte mi napsat zde do chatu. Nebo mi můžete mezi 9 a 17 hod zavolat na +420 732 985 992.

S pozdravem

Jakub Mocek, PravniPozice.cz');

        try {
            $this->chatwoot->createMessage($this->getUser()->getIdentity()->email, $message);
        } catch (\Exception $ex) {
            Debugger::log($ex->getMessage(), ILogger::EXCEPTION);
        }

        $this->sendJson([]);
    }

    public function handleDelete(int $id)
    {
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }

        $listing = $this->entityManager->getListingsRepository()->find($id);

        if ($listing->getUser()->getId() !== $this->getUser()->getId()) {
            $this->error();
        }

        $this->entityManager->remove($listing);
        $this->entityManager->flush();

        $this->flashMessage('Inzerát byl odstraněn', 'info');
        $this->redirect('this');
    }

    public function actionOut()
    {
        $this->getUser()->logout(true);
        $this->redirect('Homepage:');
    }

    public function actionVerify(string $id)
    {
        /** @var UserVerification $verification */
        $verification = $this->entityManager->getRepository(UserVerification::class)->findOneBy(['token' => $id]);

        if ($verification) {
            $verification->getUser()->setVerified(true);
            $this->entityManager->flush();
            $this->getUser()->login($verification->getUser()->toIdentity());
        } else {
            $this->error();
        }

        $this->flashMessage('Váš email byl úspěšně ověřen.', 'success');
        $this->redirect('Sign:dashboard');
    }

    public function handleLoadAres(): void
    {
        $ic = $this->getHttpRequest()->getPost('ic');

        $result = $this->authenticator->loadAresData($ic);

        $this->sendJson([ 'result' => $result ]);
    }

    public function renderRecovery(string $id)
    {
        $request = $this->entityManager->getRepository(UserRecovery::class)->findOneBy(['token' => $id]);

        if (!$request) {
            $this->error('Nesprávný token.', IResponse::S400_BAD_REQUEST);
        }

        $this->template->token = $id;
    }

    public function handleCheckEmail(): void
    {
        $email = $this->getRequest()->getPost('email');

        $this->sendJson([
            'status' => (bool)$this->entityManager->getUserRepository()->findOneByEmail($email)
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

            try {
                $data = $this->juristic->extract($url);
            } catch (\Exception $ex) {
                Debugger::log($ex->getMessage(), ILogger::ERROR);

                $this->sendJson([
                    'result' => 'Neočekávaná chyba při načítání inzerátu.'
                ]);
            }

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

    protected function createComponentActivate() : Form
    {
        $form = new Form();

        $form->addHidden('id');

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

        $form->addTextArea('content', 'Text inzerátu', 10, 10);

        $form->addHidden('salary_from', 30000)
            ->setRequired(false)
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addHidden('salary_to', 45000)
            ->setRequired(false)
            ->addRule(Form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addCheckbox('no_salary', 'Nechci uvádět mzdové rozpětí.');

        $form->addCheckbox('hourly', 'Hodinová sazba');

        $form->addCheckbox('terms')
            ->setRequired('Musíte souhlasit s podmínkami služby.')
            ->addRule(Form::EQUAL, 'Bez udělení souhlasu s podmínkami používání a ochrany osobních údajů není možné formulář odeslat.', true);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'activateSubmitted'];
        return $form;
    }

    public function activateSubmitted(Form $form, $values) : void
    {
        $listing = $this->entityManager->getListingsRepository()->findBy(['token' => $values->id]);

        if (!$listing) {
            $this->error('Inzerát nenalezen');
        }

        $listing->update([
            'title' => $values->title,
            'jobtitle' => $values->jobtitle,
            'desc' => $values->desc,
            'place' => $values->place,
            'content' => $values->content,
            'salary_from' => $values->no_salary === 1 ? 0 : $values->salary_from,
            'salary_to' => $values->no_salary === 1 ? 0 : $values->salary_to,
            'hourly' => $values->hourly,
            'scraped' => null
        ]);

        $this->mailchimp->addContact($listing->user->email, $listing->place, 'zamestnavatel');

        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($listing->user_id);
        $user->setCompany($values->company);

        $this->entityManager->flush();

        $this->getUser()->login($user->toIdentity());
        $this->redirect('Sign:dashboard');
    }

    protected function createComponentCreate() : Form
    {
        $form = new Form();

        $form->addHidden('id');
        $form->addHidden('token');

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'email@priklad.cz')
            ->setRequired('Musíte zadat platnou emailovou adresu.')
            ->addRule($form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addText('phone', 'Telefon')
            ->setHtmlAttribute('placeholder', '+420 777 888 999');

        $form->addText('contact', 'Kontaktní osoba')
            ->setHtmlAttribute('placeholder', 'Jan Novák');

        $form->addText('title', 'Titulek inzerátu')
            ->setHtmlAttribute('placeholder', 'Hledáme posilu do přátelského kolektivu')
            ->setRequired('Musíte zadat titulek inzerátu.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 140);

        $form->addText('company', 'Kdo hledá')
            ->setHtmlAttribute('placeholder', 'Úřad/instituce')
            ->setRequired('Musíte zadat název instituce/organizace.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 250);

        $form->addText('jobtitle', 'Název pozice')
            ->setHtmlAttribute('placeholder', 'Název pozice')
            ->setRequired('Musíte zadat název pozice.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka názvu pozice je %d znaků.', 80);

        $form->addTextArea('desc', 'Úvodní popisek', 10, 5)
            ->setRequired('Musíte zadat popisek.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka úvodního popisku je %d znaků.', 350);

        $form->addText('place', 'Místo (kraj) výkonu práce')
            ->setHtmlAttribute('placeholder', 'Praha')
            ->setRequired('Musíte uvést kraj výkonu práce.');

        $form->addHidden('district');
        $form->addHidden('city');

        $form->addSelect('job_type', 'Typ pracovního poměru')
            ->setItems(ListingJobType::toArray())
            ->setRequired('Musíte uvést typ pracovního poměru.');

        $form->addSelect('education', 'Požadované vzdělání')
            ->setItems(ListingEducation::toArray())
            ->setRequired('Musíte uvést minimální požadované vzdělání');

        $form->addSelect('contract_type', 'Typ pracovního úvazku')
            ->setItems(ListingContractType::toArray())
            ->setRequired('Musíte uvést typ pracovního úvazku');

        $form->addHidden('salary_from', '30000')
            ->setRequired(false)
            ->addRule($form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addHidden('salary_to', '45000')
            ->setRequired(false)
            ->addRule($form::INTEGER, 'Mzdové rozpětí musí být celé číslo.');

        $form->addCheckbox('no_salary', 'Nechci uvádět mzdové rozpětí.');

        $form->addTextArea('content', 'Text inzerátu', 10, 10);

        $form->addCheckbox('hourly', 'Hodinová sazba');

        $form->addText('url', 'Externí url adresa')
            ->setHtmlAttribute('placeholder', $this->translator->translate('https://priklad.cz/adresa'));

        $form->addCheckbox('terms')
            ->setRequired('Musíte souhlasit s podmínkami služby.')
            ->addRule($form::EQUAL, 'Bez udělení souhlasu s podmínkami používání a ochrany osobních údajů není možné formulář odeslat.', true);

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

        if (is_numeric($values->id)) {
            /** @var Listing $listing */
            $listing = $this->entityManager->getListingsRepository()->find($values->id);

            $district = str_replace('kraj', '', $values->district);
            $district = str_replace('Kraj', '', $district);
            $district = trim($district);

            $listing->setUrl($values->url !== '' ? $values->url : null);
            $listing->setTitle($values->title);
            $listing->setJobtitle($values->jobtitle);
            $listing->setEducation(ListingEducation::tryFromName($values->education));
            $listing->setContractType(ListingContractType::tryFromName($values->contract_type));
            $listing->setJobType(ListingJobType::tryFromName($values->job_type));
            $listing->setDescription($values->desc);
            $listing->setPlace(ListingPlace::tryFromName($district));
            $listing->setCity($values->city);
            $listing->setSalaryFrom($values->no_salary ? 0 : $values->salary_from);
            $listing->setSalaryTo($values->no_salary ? 0 : $values->salary_to);
            $listing->setHourly($values->hourly);
            $listing->setContent($values->content);

            $this->entityManager->flush();

            $this->redirect('Sign:dashboard');
        } else {
            try {
                $id = $this->listings->create($values);
                $this->mailchimp->addContact($values->email, $values->place, 'zamestnavatel');
            } catch (UniqueConstraintViolationException) {
                $this->flashMessage('Tento email je již přiřazen k uživatelskému účtu, pro vytvoření nového inzerátu se prosím přihlašte.', 'danger');
                $this->redirect('this');
            }
            $this->redirect('promote', ['id' => $id]);
        }
    }

    protected function createComponentSetup() : Form
    {
        $form = new Form();

        $form->addPassword('password', 'Zvolte si heslo')
            ->setRequired()
            ->addRule($form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule($form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

        $form->addPassword('password_check', 'Potvrďte heslo')
            ->setRequired()
            ->addRule($form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule($form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*')
            ->addRule($form::EQUAL, 'Hesla se musí shodovat.', $form['password']);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'setupSubmitted'];
        return $form;
    }

    public function setupSubmitted(Form $form, ArrayHash $values) : void
    {
        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($this->getUser()->getId());
        $user->setPassword($this->passwords->hash($values->password));

        $this->entityManager->flush();

        $this->redirect('Sign:dashboard');
    }

    protected function createComponentOrder(): Form
    {
        $form = new Form();

        $form->addHidden('id');

        $form->addRadioList('period', 'Varianta propagace')
            ->setItems([0, 1], false);

        $form->addText('company', 'Název společnosti')
            ->setHtmlAttribute('placeholder', 'Firma s.r.o.')
            ->setRequired('Název společnosti je povinný.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 250);

        $form->addText('ic', 'IČ')
            ->setHtmlAttribute('placeholder', '11223344')
            ->setRequired()
            ->addRule($form::INTEGER, 'IČ musí být číslo.');

        $form->addText('street', 'Ulice')
            ->setRequired();

        $form->addText('city', 'Město')
            ->setRequired();

        $form->addText('zip', 'PSČ')
            ->setRequired()
            ->addRule($form::INTEGER, 'PSČ musí být číslo')
            ->addRule($form::LENGTH, 'PSČ musí mít 5 číslic.', 5);

        $form->addSubmit('save');

        $form->setDefaults($this->getUser()->getIdentity()->data);
        $form->onSuccess[] = [$this, 'orderSubmitted'];
        return $form;
    }

    public function orderSubmitted(Form $form, $values): void
    {
        /** @var Listing $listing */
        $listing = $this->entityManager->getListingsRepository()->find($values->id);

        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($this->getUser()->getId());

        if ($values->period === 0) {
            $user->setCompany($values->company);
            $user->setIc((string)$values->ic);
            $user->setStreet($values->street);
            $user->setCity($values->city);
            $user->setZip($values->zip);

            $this->fakturoid->createContact($user);

            $invoice = new Invoice();
            $invoice->setUser($user)
                ->setListing($listing)
                ->setPlan(5)
                ->setPrice(Fakturoid::BASE_PRICE);

            $this->entityManager->persist($invoice);

            $this->fakturoid->createInvoice($invoice);

            $this->flashMessage('Na váš e-mail jsme vám právě zaslali zálohovou fakturu. Po jejím uhrazení dojde k propagaci vašeho inzerátu a zároveň obdržíte řádný daňový doklad (fakturu). Pokud potřebujete interně dodržet jiný postup (nabídka / objednávka) před samotnou úhradou, dejte nám prosím vědět na email info@verejnysektor.cz. Odpovídáme obratem a rádi vám vyhovíme.', 'success');
        } else {
            if ($user->getSlots() < 1) {
                $this->error();
            }

            $user->setSlots($user->getSlots() - 1);

            $listing->setPromoted((new \DateTime())->add(new \DateInterval('P30D')));

            $this->mailer->sendEmail('jakub@ventuco.com', 'demand', [
                'id' => $listing->getId()
            ]);

            $this->flashMessage('Propagace je aktivována.', 'success');
        }

        $this->entityManager->flush();

        $this->getUser()->login($user->toIdentity());

        $this->redirect('Sign:dashboard');
    }

    protected function createComponentInfo(): Form
    {
        $form = new Form();

        $form->addText('company', 'Název společnosti')
            ->setHtmlAttribute('placeholder', 'Firma s.r.o.')
            ->setRequired('Název společnosti je povinný.')
            ->addRule($form::MAX_LENGTH, 'Maximální délka popisku je %d znaků.', 250);

        $form->addText('ic', 'IČ')
            ->setHtmlAttribute('placeholder', '11223344')
            ->addRule($form::INTEGER, 'IČ musí být číslo.');

        $form->addText('street', 'Ulice');

        $form->addText('city', 'Město');

        $form->addText('zip', 'PSČ')
            ->addRule($form::INTEGER, 'PSČ musí být číslo')
            ->addRule($form::LENGTH, 'PSČ musí mít 5 číslic.', 5);

        $form->addUpload('image', 'Obrázek/logo společnosti')
            ->setRequired(false)
            ->addRule($form::IMAGE, 'Obrázek musí být JPEG, PNG nebo GIF.')
            ->addRule($form::MAX_FILE_SIZE, 'Maximální velikost souboru je 32 MB.', 32 * 1024 * 1024);

        $form->addTextArea('desc', 'Profil společnosti', 10, 8)
            ->setHtmlAttribute('placeholder', 'Popište stručně profil Vaší společnosti a představte ji uchazečům o zaměstnání');

        $form->addText('web', 'Odkaz na web')
            ->setHtmlAttribute('placeholder', 'https://priklad.cz')
            ->addRule($form::URL, 'Web musí být validní URL adresa.');

        $form->addText('linkedin', 'Odkaz na LinkedIn')
            ->setHtmlAttribute('placeholder', 'https://linkedin.com/priklad.firmy')
            ->addRule($form::URL, 'Linkedin musí být validní URL adresa.');

        $form->addText('contact', 'Kontaktní osoba');

        $form->addSubmit('save');

        $form->setDefaults($this->getUser()->getIdentity()->data);
        $form->onSuccess[] = [$this, 'infoSubmitted'];
        return $form;
    }

    public function infoSubmitted(Form $form, ArrayHash $values) : void
    {
        /** @var User $user */
        $user = $this->entityManager->getUserRepository()->find($this->getUser()->getId());

        if ($values->image->isOk() && $values->image->isImage()) {
            /** @var Image $image */
            $image = $values->image->toImage();
            $image->resize(400, 400, Image::FIT);

            $this->cdn->upload('logos/' . $this->getUser()->getId() . '.png', $image->toString(Image::PNG), 'image/png');

            $user->setImage(true);
        }

        unset($values->image);
        $user->setCompany($values->company);
        $user->setIc((string)$values->ic);
        $user->setStreet($values->street);
        $user->setCity($values->city);
        $user->setZip($values->zip);
        $user->setDescription($values->desc);
        $user->setWeb($values->web);
        $user->setLinkedin($values->linkedin);
        $user->setContact($values->contact);

        $this->entityManager->flush();

        $this->getUser()->login($user->toIdentity());

        $this->flashMessage('Uloženo', 'success');
        $this->redirect('this');
    }

    protected function createComponentForgotten() : Form
    {
        $form = new Form();

        $form->addEmail('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Email')
            ->setRequired('Musíte vyplnit emailovou adresu.')
            ->addRule($form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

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
            ->addRule($form::EMAIL, 'Musíte zadat platnou emailovou adresu.');

        $form->addPassword('password', 'Heslo')
            ->setHtmlAttribute('placeholder', 'Heslo')
            ->setRequired('Musíte vyplnit heslo.')
            ->addRule($form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule($form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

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

    protected function createComponentRecovery(): Form
    {
        $form = new Form();

        $form->addHidden('token');

        $form->addPassword('password', 'Zvolte si heslo')
            ->setHtmlAttribute('placeholder', 'Zvolte si nové heslo')
            ->setRequired()
            ->addRule($form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule($form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*');

        $form->addPassword('password_check', 'Potvrďte heslo')
            ->setHtmlAttribute('placeholder', 'Potvrďte heslo')
            ->setRequired()
            ->addRule($form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', 6)
            ->addRule($form::PATTERN, 'Musí obsahovat číslici', '.*[0-9].*')
            ->addRule($form::EQUAL, 'Hesla se musí shodovat.', $form['password']);

        $form->addSubmit('submit');

        $form->onSuccess[] = [$this, 'recoverySubmitted'];
        return $form;
    }

    public function recoverySubmitted(Form $form, ArrayHash $values): void
    {
        /** @var UserRecovery $request */
        $request = $this->entityManager->getRepository(UserRecovery::class)->findOneBy(['token' => $values->token]);

        $user = $request->getUser();
        $user->setPassword($this->passwords->hash($values->password));

        $this->entityManager->remove($request);
        $this->entityManager->flush();

        $this->flashMessage('Vaše heslo bylo změněno.', 'success');
        $this->redirect('Sign:in');
    }

}
