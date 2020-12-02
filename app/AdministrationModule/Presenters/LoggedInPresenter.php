<?php

namespace App\AdministrationModule\Presenters;

trait LoggedInPresenter
{

    public function startup()
    {
        parent::startup();

        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect('Sign:in');
        }
    }

}