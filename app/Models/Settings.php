<?php

namespace App\Models;

use Nette\Database\Context;

final class Settings implements \ArrayAccess
{
    /** @var Context */
    private $database;

    /** @var array */
    private $data;

    public function __construct(Context $database)
    {
        $this->database = $database;
        $this->data = $this->database->table('settings')->fetchPairs('key', 'value');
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