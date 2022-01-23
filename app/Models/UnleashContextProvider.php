<?php

namespace App\Models;

use Nette\Http\Session;
use Nette\Security\User;
use Tracy\Debugger;
use Unleash\Client\Configuration\UnleashContext;

final class UnleashContextProvider implements \Unleash\Client\ContextProvider\UnleashContextProvider
{

    public function __construct(private User $user, private Session $session) { }

    public function getContext() : UnleashContext
    {
        $context = new UnleashContext();
        $context->setCurrentUserId($this->user->getId());
        $context->setIpAddress($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR']);
        $context->setSessionId($this->session->getId());
        $context->setEnvironment(Debugger::$productionMode ? 'Production' : 'dev');

        return $context;
    }

}