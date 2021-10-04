<?php

namespace App\Models;

use Nette\Database\Explorer;

final class Settings implements \ArrayAccess
{

    /** @var array */
    private array $data;

    public function __construct(private Explorer $database, string $recaptchaSiteKey, string $recaptchaSecretKey)
    {
        $this->data = $this->database->table('settings')->fetchPairs('key', 'value');
        $this->data['recaptchaSiteKey'] = $recaptchaSiteKey;
        $this->data['recaptchaSecretKey'] = $recaptchaSecretKey;
    }

    public function offsetExists($offset) : bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet($offset) : mixed
    {
        return $this->data[$offset];
    }

    public function offsetSet($offset, $value) : void
    {
        $this->data[$offset] = $value;
        $this->database->table('settings')->where('key', $offset)->update(['value' => $value]);
    }

    public function offsetUnset($offset) : void
    {
        unset($this->data[$offset]);
        $this->database->table('settings')->where('key', $offset)->delete();
    }

}