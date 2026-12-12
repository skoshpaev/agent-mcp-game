<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class OperatorTokenVerifier
{
    public function __construct(
        #[Autowire('%env(COLONY_OPERATOR_TOKEN)%')]
        private readonly string $operatorToken,
    ) {
    }

    public function isAuthorized(?string $authorization): bool
    {
        return $this->operatorToken !== ''
            && $authorization !== null
            && preg_match('/\ABearer\s+(\S+)\z/i', $authorization, $matches) === 1
            && hash_equals($this->operatorToken, $matches[1]);
    }
}
