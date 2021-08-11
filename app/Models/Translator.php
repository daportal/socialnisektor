<?php

namespace App\Models;

use Nette\Caching\Cache;
use Nette\Caching\Storages\FileStorage;
use Nette\Caching\Storages\SQLiteJournal;
use Nette\Database\Context;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;

final class Translator implements \Nette\Localization\Translator
{

    use SmartObject;

    /** @var Context */
    private $database;

    /** @var Cache */
    private $cache;

    /** @var array */
    private $translations;

    public function __construct(Context $database)
    {
        $this->database = $database;

        $storage = new FileStorage(__DIR__ . '/../../temp/cache');
        $this->cache = new Cache($storage, 'translations');

        $this->translations = $this->cache->load('translations', function (&$dependencies) use ($database) {
            $dependencies[Cache::EXPIRE] = '3 days';
            return $database->table('texts')->fetchPairs('hash', 'text');
        });
    }

    public function translate($message, ...$parameters): string
    {
        if (!isset($this->translations[sha1($message)])) {
            $this->database->table('texts')->insert([
                'hash' => sha1($message),
                'original' => $message,
                'text' => $message
            ]);
            $this->cache->remove('translations');
            $this->translations[sha1($message)] = $message;

            return sprintf($message, ...$parameters);
        }

        return sprintf($this->translations[sha1($message)], ...$parameters);
    }

    public function getTranslations() : array
    {
        return $this->database->table('texts')->fetchAll();
    }

    public function editTranslations(ArrayHash $values) : void
    {
        foreach ($values as $key => $value) {
            $this->database->table('texts')->get($key)->update(['text' => $value]);
        }

        $this->cache->remove('translations');
    }

}