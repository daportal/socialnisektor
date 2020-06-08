<?php

namespace App\Models;

use Nette\Database\Context;
use Nette\Database\UniqueConstraintViolationException;
use Nette\Security\AuthenticationException;
use Nette\Security\IAuthenticator;
use Nette\Security\Identity;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\SmartObject;

final class Authenticator implements IAuthenticator
{
    use SmartObject;

    /** @var Context */
    private $database;

    /** @var Passwords */
    private $passwords;

    public function __construct(Context $database)
    {
        $this->database = $database;
        $this->passwords = new Passwords();
    }

    /**
     * @param array $credentials
     * @return IIdentity
     * @throws AuthenticationException
     */
    public function authenticate(array $credentials) : IIdentity
    {
        list($email, $password) = $credentials;

        $row = $this->database->table('users')->where('email', $email)->fetch();

        if (!$row) {
            throw new AuthenticationException('User does not exist.');
        }

        if (!$this->passwords->verify($password, $row->password)) {
            throw new AuthenticationException('Wrong password.');
        }

        if ($this->passwords->needsRehash($row->password)) {
            $row->update(['password' => $this->passwords->hash($password)]);
        }

        $identity = $row->toArray();
        unset($identity['password']);
        return new Identity($row->id, 0, $identity);
    }

    /**
     * @param string $email
     * @param string $password
     * @return int
     * @throws UniqueConstraintViolationException
     */
    public function createUser(string $email, string $password) : int
    {
        return $this->database->table('users')->insert([
            'email' => $email,
            'password' => $this->passwords->hash($password)
        ])->getPrimary();
    }
}