<?php

namespace App\Presenters;

final class HomepagePresenter extends BasePresenter
{

    public function renderDefault()
    {
        $this->template->listings = $this->listings->getList();
    }

    public function renderDetail($slug, $id)
    {
        $this->template->listing = $this->listings->get($id);
    }

}
