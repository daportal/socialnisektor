<?php

namespace App\Models;

use Nette\Database\Context;
use Nette\Security\AuthenticationException;
use Nette\Security\IAuthenticator;
use Nette\Security\Identity;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\Security\SimpleIdentity;
use Nette\SmartObject;
use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

final class AdminAuthenticator implements IAuthenticator
{

    use SmartObject;

    /** @var Context */
    private $database;

    /** @var Passwords */
    private $passwords;

    /** @var GoogleAuthenticator */
    private $tfa;

    public function __construct(Context $database)
    {
        $this->database = $database;
        $this->passwords = new Passwords();
        $this->tfa = new GoogleAuthenticator();
    }

    /**
     * @param array $credentials
     * @return IIdentity
     * @throws AuthenticationException
     */
    public function authenticate(array $credentials): IIdentity
    {
        list($username, $password) = $credentials;

        $row = $this->database->table('admin_users')->where('username', strtolower($username))->fetch();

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
        return new Identity($row->id, 0, $identity);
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