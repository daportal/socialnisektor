<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Translator;
use Nette\Application\BadRequestException;
use Nette\Application\Request;
use Nette\Application\UI\Presenter;
use Nette\DI\Attributes\Inject;

final class Error4xxPresenter extends Presenter
{

    #[Inject]
    public Translator $translator;

	public function startup(): void
	{
		parent::startup();
		if (!$this->getRequest()->isMethod(Request::FORWARD)) {
			$this->error();
		}
	}

	public function renderDefault(BadRequestException $exception): void
	{
		$file = __DIR__ . "/templates/Error/{$exception->getCode()}.latte";

        $this->template->setTranslator($this->translator);
		$this->template->setFile(is_file($file) ? $file : __DIR__ . '/templates/Error/4xx.latte');
        $this->template->active = '';
        $this->template->websiteName = '';
        $this->template->version = '3.4';
        $this->template->pushEnabled = false;
	}

}
