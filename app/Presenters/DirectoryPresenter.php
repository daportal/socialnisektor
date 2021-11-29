<?php

namespace App\Presenters;

use Nette\Application\UI\Form;
use Nette\Utils\ArrayHash;
use Nette\Utils\Strings;

final class DirectoryPresenter extends BasePresenter
{

    const TYPES = [
        'Procesní právo: Soudní spory',
        'Rodinné právo: Rozvod, manželské smlouvy, péče o děti',
        'Občanské právo: Sousedské',
        'Stavební právo: Development, jednání s úřady a se soudy',
        'Smluvní právo: Příprava smlouvy, sepis, projednání s protistranou aj.',
        'Bytové právo: Prodej bytu, koupě bytu, nájem',
        'Banky a finanční instituce: Jednání s bankami, úvěry a jejich zajištění',
        'Trestní právo',
        'Správní právo: Jednání s úřady',
        'Autorské právo, software aj.',
        'Patenty, vynálezy, design aj.',
        'Pracovní právo',
        'Insolvence, exekuce, oddlužení',
        'Vymáhání pohledávek',
        'Vztahy se zahraničím',
        'Jednání s právníkem protistrany'
    ];

    public function renderOffice(int $ic, string $name)
    {
        $result = $this->listings->getOffice($ic);

        if (!$result) {
            $this->error();
        }

        $this->template->office = $result[0];
        $this->template->listings = $result[1];
    }

    public function renderList(string $letter = '')
    {
        $letter = substr($letter, 0, 1);
        $offices = $this->listings->getOffices($letter);

        if ($letter !== '') {
            $this->template->letterFilter = $letter;
        }

        $this->template->offices = array_map(function ($item) {
            $arr = $item->toArray();

            $arr['letter'] = Strings::toAscii($item->name)[0];

            return ArrayHash::from($arr);
        }, $offices);
    }

    public function handleGetLocations() : void
    {
        $locations = array_map(function ($item) {
            if ($item->lat === null || $item->lng === null) {
                return false;
            }

            return [
                'name' => $item->name,
                'slug' => Strings::webalize($item->name),
                'ic' => $item->ic,
                'lat' => $item->lat,
                'lng' => $item->lng
            ];
        }, $this->listings->getOffices());

        $this->sendJson(['locations' => array_values($locations)]);
    }

    public function createComponentDemand() : Form
    {
        $form = new Form();
        $form->setTranslator($this->translator);

        $form->addSelect('type', '', self::TYPES)
            ->setPrompt('Vyberte kategorii služeb')
            ->setRequired('Vyberte kategorii');

        $form->addTextArea('note', 'Podrobnější nástin Vašeho problému (abychom blíže věděli, koho přesně Vám doporučit) - nepovinné');

        $form->addText('email', 'Zadejte Váš e-mail')
            ->setHtmlAttribute('placeholder', $this->translator->translate('Zadejte Váš e-mail'))
            ->setRequired('Zadejte prosím platnou emailovou adresu.')
            ->addRule(Form::EMAIL, 'Zadejte prosím platnou emailovou adresu.');

        $form->addSubmit('send', 'Poptat právní služby');

        $form->onSuccess[] = [$this, 'demandSubmitted'];
        return $form;
    }

    public function demandSubmitted(Form $form, $values) : void
    {
        $this->mailer->sendEmail('info@pravnipozice.cz', 'demand', [
            'email' => $values->email,
            'type' => self::TYPES[$values->type],
            'note' => $values->note,
            'page' => (string)$this->getHttpRequest()->getUrl()
        ]);

        $this->template->sent = true;
        $this->redrawControl('demand');
    }

}