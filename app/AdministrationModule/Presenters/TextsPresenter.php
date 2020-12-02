<?php

namespace App\AdministrationModule\Presenters;

use App\Models\Translator;
use Nette\Application\UI\Form;

final class TextsPresenter extends BasePresenter
{

    use LoggedInPresenter;

    /** @var Translator @inject */
    public $translator;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'texts';
    }

    public function renderDefault()
    {

    }

    protected function createComponentEditForm() : Form
    {
        $form = new Form();

        foreach ($this->translator->getTranslations() as $translation) {
            $form->addTextArea($translation->id, $translation->original)
                ->setDefaultValue($translation->text);
        }

        $form->onSuccess[] = [$this, 'editSubmitted'];
        return $form;
    }

    public function editSubmitted(Form $form, $values) : void
    {
        $this->translator->editTranslations($values);

        $this->flashMessage('Uloženo.', 'success');
        $this->redirect('this');
    }

}