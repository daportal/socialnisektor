<?php

declare(strict_types=1);

namespace App\AdministrationModule\Presenters;

use App\Models\Translator;
use Nette\Application\UI\Form;
use Nette\DI\Attributes\Inject;
use Nette\Utils\ArrayHash;

final class TextsPresenter extends BasePresenter
{

    use LoggedInPresenter;

    #[Inject]
    public Translator $translator;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'texts';
    }

    protected function createComponentEditForm(): Form
    {
        $form = new Form();

        foreach ($this->translator->getTranslations() as $translation) {
            $form->addTextArea((string)$translation->id, $translation->original)
                ->setDefaultValue($translation->text);
        }

        $form->onSuccess[] = [$this, 'editSubmitted'];
        return $form;
    }

    public function editSubmitted(Form $form, ArrayHash $values): void
    {
        $this->translator->editTranslations($values);

        $this->flashMessage('Uloženo.', 'success');
        $this->redirect('this');
    }

}