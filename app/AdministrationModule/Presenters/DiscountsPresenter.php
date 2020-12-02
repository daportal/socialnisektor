<?php

namespace App\AdministrationModule\Presenters;

use App\Models\ThePay;

final class DiscountsPresenter extends BasePresenter
{

    use LoggedInPresenter;

    /** @var ThePay @inject */
    public $thePay;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'discounts';
    }

    public function renderDefault()
    {
        $this->template->coupons = $this->thePay->getCoupons()->order('id DESC');
    }

    public function handleGenerate()
    {
        $this->thePay->generateCoupons(10);

        $this->redirect('this');
    }

}