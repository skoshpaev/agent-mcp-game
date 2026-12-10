<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class CommandTokenVerifier
{
    public function __construct(
        #[Autowire('%env(COLONY_COMMAND_TOKEN)%')]
        private readonly string $commandToken,
    ) {
    }

    public function isAuthorized(?string $authorization): bool
    {
        return $this->commandToken !== ''
            && $authorization !== null
            && preg_match('/\ABearer\s+(\S+)\z/i', $authorization, $matches) === 1
            && hash_equals($this->commandToken, $matches[1]);
    }
}
