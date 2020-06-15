<?php

namespace App\Models;

use Nette\Database\Context;
use Nette\Security\User;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;
use Nette\Utils\Random;

final class Listings
{

    use SmartObject;

    /** @var Context */
    private $database;

    /** @var Authenticator */
    private $authenticator;

    /** @var User */
    private $user;

    public function __construct(Context $database, Authenticator $authenticator, User $user)
    {
        $this->database = $database;
        $this->authenticator = $authenticator;
        $this->user = $user;
    }

    /**
     * @param ArrayHash $values
     * @return int
     * @throws MissingPasswordException
     * @throws \Nette\Security\AuthenticationException
     */
    public function create(ArrayHash $values): int
    {
        if ($this->user->isLoggedIn()) {
            $user_id = $this->user->getId();
        } else {
            $password = Random::generate();
            $user_id = $this->authenticator->createUser($values->email, $password, $values->company, $values->phone);
        }

        $id = $this->database->table('listings')->insert([
            'user_id' => $user_id,
            'title' => $values->title,
            'jobtitle' => $values->jobtitle,
            'desc' => $values->desc,
            'place' => $values->place,
            'salary_from' => $values->salary_from,
            'salary_to' => $values->salary_to,
            'content' => $values->content
        ])->getPrimary();

        if (!$this->user->isLoggedIn()) {
            $this->user->login($values->email, $password);
            $this->user->setExpiration('14 days');
            throw new MissingPasswordException();
        }

        return $id;
    }

}