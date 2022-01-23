<?php

namespace App\Models;

use GuzzleHttp\Client;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use Nette\Database\UniqueConstraintViolationException;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\Security\SimpleIdentity;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Random;

final class Authenticator implements \Nette\Security\Authenticator
{

    use SmartObject;

    /** @var Passwords */
    private Passwords $passwords;

    public function __construct(private Explorer $database)
    {
        $this->passwords = new Passwords();
    }

    /**
     * @param string $user
     * @param string $password
     * @return IIdentity
     * @throws AuthenticationException
     */
    public function authenticate(string $user, string $password): IIdentity
    {
        $row = $this->database->table('users')->where('email', strtolower($user))->fetch();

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
        return new SimpleIdentity($row->id, 0, $identity);
    }

    /**
     * @param string $email
     * @param string $password
     * @param string $company
     * @param string|null $phone
     * @param string|null $contact
     * @return int
     */
    public function createUser(string $email, string $password, string $company, ?string $phone = null, ?string $contact = null): int
    {
        return $this->database->table('users')->insert([
            'email' => strtolower($email),
            'password' => $this->passwords->hash($password),
            'company' => $company,
            'phone' => $phone,
            'contact' => $contact,
            'registered' => new DateTime()
        ])->getPrimary();
    }

    /**
     * @return Selection
     */
    public function getList() : Selection
    {
        return $this->database->table('users');
    }

    public function get(int $id) : ?ActiveRow
    {
        return $this->database->table('users')->get($id);
    }

    /**
     * @param int $id
     * @param string $password
     */
    public function changePassword(int $id, string $password) : void
    {
        $this->database->table('users')->get($id)->update(['password' => $this->passwords->hash($password)]);
    }

    /**
     * @param int $user_id
     * @return string
     */
    public function createVerification(int $user_id) : string
    {
        $exist = $this->database->table('users_verification')->where('user_id', $user_id)->fetch();

        if ($exist) {
            return $exist->token;
        }

        $token = Random::generate(32);

        while ($this->database->table('users_verification')->where('token', $token)->fetch() !== null) {
            $token = Random::generate(32);
        }

        $this->database->table('users_verification')->insert([
            'user_id' => $user_id,
            'created' => new DateTime(),
            'token' => $token
        ]);

        return $token;
    }

    /**
     * @param string $token
     * @return bool
     */
    public function verify(string $token) : bool
    {
        $verification = $this->database->table('users_verification')->where('token', $token)->fetch();

        if ($verification) {
            $verification->ref('user_id')->update(['verified' => 1]);
            return true;
        }

        return false;
    }

    /**
     * @param int $id
     * @param ArrayHash $values
     * @return SimpleIdentity
     */
    public function updateUser(int $id, ArrayHash $values) : SimpleIdentity
    {
        foreach ($values as $key => $value) {
            if ($value === '') {
                $values->{$key} = null;
            }
        }

        $row = $this->database->table('users')->get($id);

        $row->update($values);

        $identity = $row->toArray();
        unset($identity['password']);
        return new SimpleIdentity($row->id, 0, $identity);
    }

    public function checkPromo(string $code) : bool
    {
        $promo = $this->database->table('promocodes')->where('code', $code)->fetch();

        if (!$promo) {
            return false;
        }

        if ($promo->used !== null) {
            return false;
        }

        return true;
    }

    /**
     * @param string $email
     * @return bool
     */
    public function checkEmail(string $email) : bool
    {
        return (bool)$this->database->table('users')->where('email', $email)->fetch();
    }

    /**
     * @param string $token
     * @param int|null $district
     */
    public function saveNotificationsToken(string $token, ?int $district) : void
    {
        try {
            $this->database->table('notifications')->insert([
                'token' => $token,
                'district' => $district,
                'subscribed_on' => new DateTime()
            ]);
        } catch (UniqueConstraintViolationException) {

        }
    }

    /**
     * @param string $token
     */
    public function deleteNotificationsToken(string $token) : void
    {
        $this->database->table('notifications')->where('token', $token)->delete();
    }

    public function loadAresData(string $ic) : array
    {
        $client = new Client();

        $result = $client->get('https://wwwinfo.mfcr.cz/cgi-bin/ares/darv_std.cgi?ico=' . $ic);

        try {
            $body = new \SimpleXMLElement($result->getBody());

            $ns = $body->getDocNamespaces();
            $data = $body->children($ns['are']);

            if (intval($data->Odpoved->Pocet_zaznamu[0]) > 0) {
                $address = $data->Odpoved->Zaznam->Identifikace->Adresa_ARES->children($ns['dtt']);

                return [
                    'company' => strval($data->Odpoved->Zaznam->Obchodni_firma[0]),
                    'street' => strval($address->Nazev_ulice) . ' ' . strval($address->Cislo_domovni),
                    'city' => strval($address->Nazev_obce),
                    'zip' => strval($address->PSC)
                ];
            }
        } catch (\Exception $ex) {

        }

        return [];
    }

    /**
     * @param string $token
     * @return bool
     */
    public function checkNotificationsToken(string $token) : bool
    {
        return (bool)$this->database->table('notifications')->where('token', $token)->fetch();
    }

    /**
     * @param string $email
     * @return string|null
     */
    public function createRecovery(string $email) : ?string
    {
        $user = $this->database->table('users')->where('email', strtolower($email))->fetch();

        if ($user) {
            $token = Random::generate(22);

            while ($this->database->table('users_recovery')->where('token', $token)->fetch()) {
                $token = Random::generate(22);
            }

            $this->database->table('users_recovery')->insert([
                'user_id' => $user->id,
                'token' => $token
            ]);

            return $token;
        }

        return null;
    }

    /**
     * @param string $token
     * @return ActiveRow|null
     */
    public function verifyRecovery(string $token) : ?ActiveRow
    {
        return $this->database->table('users_recovery')->where('token', $token)->fetch();
    }
}