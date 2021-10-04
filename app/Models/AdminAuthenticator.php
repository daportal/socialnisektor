<?php

namespace App\Models;

use Nette\Database\Explorer;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\Security\SimpleIdentity;
use Nette\SmartObject;
use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

final class AdminAuthenticator implements \Nette\Security\Authenticator
{

    use SmartObject;

    /** @var Passwords */
    private Passwords $passwords;

    /** @var GoogleAuthenticator */
    private GoogleAuthenticator $tfa;

    public function __construct(private Explorer $database)
    {
        $this->passwords = new Passwords();
        $this->tfa = new GoogleAuthenticator();
    }

    /**
     * @param string $user
     * @param string $password
     * @return IIdentity
     * @throws AuthenticationException
     */
    public function authenticate(string $user, string $password): IIdentity
    {
        $row = $this->database->table('admin_users')->where('username', strtolower($user))->fetch();

        if (!$row) {
            throw new AuthenticationException('Nesprávné údaje.');
        }

        if (!$this->passwords->verify($password, $row->password)) {
            throw new AuthenticationException('Nesprávné údaje.');
        }

        if ($this->passwords->needsRehash($row->password)) {
            $row->update(['password' => $this->passwords->hash($password)]);
        }

        $identity = $row->toArray();
        unset($identity['password']);
        return new SimpleIdentity($row->id, 0, $identity);
    }

    public function getIdentity(int $id) : SimpleIdentity
    {
        $user = $this->database->table('admin_users')->get($id);

        return new SimpleIdentity($id, 0, $user->toArray());
    }

    public function checkTfa($code) : bool
    {
        $secret = $this->database->table('settings')->where('key', 'tfaSecret')->fetch();

        if (!$secret) {
            return false;
        }

        return $this->tfa->checkCode($secret->value, $code);
    }

    public function getQrCode() : string
    {
        $secret = $this->database->table('settings')->where('key', 'tfaSecret')->fetch();

        if (!$secret) {
            return false;
        }

        return GoogleQrUrl::generate('administrace', $secret->value, 'PrávníPozice.cz');;
    }

}