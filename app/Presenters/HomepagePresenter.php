<?php

namespace App\Presenters;

use App\Models\Listings;
use App\Models\Mailchimp;
use Nette\Application\UI\Form;
use Nette\Http\FileUpload;
use Nette\Http\IResponse;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Helpers;
use Nette\Utils\Paginator;
use Nette\Utils\Strings;
use Postmark\Models\PostmarkAttachment;

final class HomepagePresenter extends BasePresenter
{

    /** @var Paginator */
    private Paginator $paginator;

    /** @var Mailchimp @inject */
    public Mailchimp $mailchimp;

    public function actionDefault(string $order = '', string $region = 'cr')
    {
        $this->paginator = new Paginator();
        $this->paginator->setItemsPerPage(15);
        $this->paginator->setItemCount($this->listings->getTotalCount(Helpers::falseToNull($region)));

        $this->template->activeRegion = array_search($region, Listings::REGIONS_TRANSFORMED);
        $this->template->paginator = $this->paginator;
        $this->template->regions = Listings::REGIONS;
        $this->template->order = $order;
    }

    public function renderDefault(string $order = '', string $region = 'cr')
    {
        $orderBy = match ($order) {
            '' => 'inserted DESC',
            'insertedASC' => 'inserted ASC',
            'salaryDESC' => 'salary_to DESC',
            'salaryASC' => 'salary_to ASC',
        };

        $this->getSession('listings')->queue = $this->listings->getList(80, 0, $region, $orderBy);
        $this->template->listings = $listings = $this->listings->getList($this->paginator->getLength(), $this->paginator->getOffset(), $region, $orderBy);
        $this->template->premium = $this->listings->getPremium();

        foreach ($listings as $item) {
            $this->listings->addView($item->id);
        }

        $this->template->active = 'listings';
    }

    public function handleLoadMore(int $page) : void
    {
        $this->paginator->setPage($page + 1);

        $this->redrawControl('listings');
        $this->redrawControl('loader');
    }

    public function renderDetail($slug, int $id)
    {
        try {
            $this->template->listing = $this->listings->get($id);
        } catch (\Exception $ex) {
            $this->error($ex->getMessage(), IResponse::S404_NOT_FOUND);
        }

        $queue = $this->getSession('listings')->queue;

        if ($queue && count($queue) > 0) {
            $iterator = new \ArrayIterator($queue);

            foreach ($queue as $key => $q) {
                if ($q->id === $id) {
                    $index = $key;
                    break;
                }
            }

            if (isset($index) && $index > 0) {
                $iterator->seek($index - 1);
                $this->template->prev = $iterator->current();
            }

            $iterator->next();
            $iterator->next();
            $this->template->next = $iterator->current();
        }

        $this->template->expired = (new DateTime())->sub(new \DateInterval('P3M'));
    }

    public function renderPricing()
    {
        if ($this->getSession('promo')->value !== null) {
            $this->template->discounted = true;
        }

        $this->template->settings = $this->settings;
        $this->template->active = 'about';
    }

    public function renderStats()
    {
        $this->template->active = 'stats';
    }

    public function handleLoadToast() : void
    {
        $listing = $this->listings->getRandom(1);

        $this->sendJson([
            'minutes_ago' => rand(2, 59),
            'title' => $listing[0]->title,
            'id' => $listing[0]->id
        ]);
    }

    public function createComponentPromo() : Form
    {
        $form = new Form();

        $form->addText('code', 'Promo kód')
            ->setRequired('Vyplňte prosím promo kód.');

        $form->addSubmit('apply', 'Uplatnit');

        $form->onSuccess[] = [$this, 'promoSubmitted'];
        return $form;
    }

    public function promoSubmitted(Form $form, ArrayHash $values) : void
    {
        $result = $this->authenticator->checkPromo($values->code);

        if (!$result) {
            $this->flashMessage('Tento promokód neexistuje nebo již byl použit.', 'danger');
            $this->redirect('this');
        }

        $this->getSession('promo')->value = $values->code;
        $this->getSession('promo')->setExpiration('40 minutes');
        $this->redirect('this');
    }

    protected function createComponentUnlockForm() : Form
    {
        $form = new Form();

        $form->addText('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Váš email')
            ->setRequired('Musíte vyplnít Váš email.')
            ->addRule(Form::EMAIL, 'Musíte vyplnit platnou emailovou adresu.');

        $form->addSubmit('save');

        $form->onSuccess[] = [$this, 'unlockSubmitted'];
        return $form;
    }

    public function unlockSubmitted(Form $form, $values) : void
    {
        $this->mailchimp->addContact($values->email);

        $this->template->formSuccess = true;
        $this->redrawControl('contact');
    }

    protected function createComponentNewsletterForm() : Form
    {
        $form = new Form();

        $form->addHidden('region');

        $form->addText('email', 'Email')
            ->setHtmlAttribute('placeholder', 'Váš email')
            ->setRequired('Musíte vyplnít Váš email.')
            ->addRule(Form::EMAIL, 'Musíte vyplnit platnou emailovou adresu.');

        $form->addSubmit('save');

        $form->onSuccess[] = [$this, 'newsletterSubmitted'];
        return $form;
    }

    public function newsletterSubmitted(Form $form, $values) : void
    {
        $this->mailchimp->addContact($values->email, $values->region);

        $this->template->formSuccess = true;
        $this->redrawControl('newsletter');
    }

    protected function createComponentReply() : Form
    {
        $form = new Form();

        $form->addHidden('id');

        $form->addText('name', 'Vaše jméno')
            ->setRequired('Zadejte prosím vaše celé jméno.');

        $form->addText('email', 'Váš e-mail')
            ->setRequired('Zadejte prosím platnou e-mailovou adresu.')
            ->addRule(Form::EMAIL, 'Zadejte prosím platnou e-mailovou adresu.');

        $form->addUpload('cv', 'Životopis')
            ->addRule(Form::MAX_FILE_SIZE, 'Maximální velikost je 8 MB.', 8* 1024 * 1024)
            ->addRule(Form::MIME_TYPE, 'Životopis musí být ve formátu PDF, ODT, DOC nebo DOCX.', ['application/pdf', 'application/vnd.oasis.opendocument.text', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

        $form->addTextArea('message', 'Odpověď');

        $form->addCheckbox('save');

        $session = $this->getSession('applicant');

        if ($session->email != null) {
            $form->setDefaults([
                'email' => $session->email,
                'name' => $session->name,
                'message' => $session->message,
                'save' => true,
            ]);
        }

        $form->onSuccess[] = [$this, 'replySubmitted'];
        return $form;
    }

    public function replySubmitted(Form $form, $values) : void
    {
        $session = $this->getSession('applicant');

        /** @var FileUpload $cv */
        $cv = $values->cv;
        if ($cv->isOk()) {
            if (!in_array($cv->getContentType(), ['application/pdf', 'application/vnd.oasis.opendocument.text', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])) {
                $this->flashMessage('Životopis musí být ve formátu PDF, ODT, DOC nebo DOCX.', 'danger');
                $this->redirect('this');
            }

            $this->cdn->upload('applicants/' . $values->email . '/' . $cv->getSanitizedName(), $cv->getContents(), $cv->getContentType());

            $url = $this->cdn->getAsset('applicants/' . $values->email . '/' . $cv->getSanitizedName());

            $att = PostmarkAttachment::fromRawData($cv->getContents(), $cv->getSanitizedName(), $cv->getContentType());
        } elseif ($session->url != null) {
            $file = file_get_contents($session->url);

            $att = PostmarkAttachment::fromRawData($file, $session->file_name, $session->file_type);
        }

        if ($values->save) {
            $session->setExpiration('30 days');

            $session->email = $values->email;
            $session->name = $values->name;
            $session->message = $values->message;

            if (isset($url)) {
                $session->url = $url;
                $session->file_name = $cv->getSanitizedName();
                $session->file_type = $cv->getContentType();
            }
        }

        $listing = $this->listings->get($values->id);

        $this->mailer->sendEmail($listing->user->email, 25423090, [
            'name' => $values->name,
            'email' => $values->email,
            'message' => $values->message,
            'id' => $values->id,
            'title' => $listing->title
        ], isset($url) ? $att : null, $values->email);

        $this->flashMessage('Vaše odpověď byla úpsěšně odeslána.', 'info');
        $this->redirect('this');
    }

}
