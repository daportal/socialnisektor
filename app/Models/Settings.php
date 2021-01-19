<?php

namespace App\Models;

use Nette\Database\Explorer;

final class Settings implements \ArrayAccess
{
    /** @var Explorer */
    private $database;

    /** @var array */
    private $data;

    public function __construct(Explorer $database, string $recaptchaSiteKey, string $recaptchaSecretKey)
    {
        $this->database = $database;
        $this->data = $this->database->table('settings')->fetchPairs('key', 'value');
        $this->data['recaptchaSiteKey'] = $recaptchaSiteKey;
        $this->data['recaptchaSecretKey'] = $recaptchaSecretKey;
    }

    public function offsetExists($offset)
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet($offset)
    {
        return $this->data[$offset];
    }

    public function offsetSet($offset, $value)
    {
        $this->data[$offset] = $value;
        $this->database->table('settings')->where('key', $offset)->update(['value' => $value]);
    }

    public function offsetUnset($offset)
    {
        unset($this->data[$offset]);
        $this->database->table('settings')->where('key', $offset)->delete();
    }

}