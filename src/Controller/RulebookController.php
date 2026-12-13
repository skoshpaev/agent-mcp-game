<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Query\RulebookReadService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RulebookController
{
    public function __construct(private readonly RulebookReadService $rulebook)
    {
    }

    #[Route('/api/v1/rulebook', name: 'api_rulebook', methods: ['GET'])]
    public function show(): Response
    {
        return new Response($this->rulebook->read(), Response::HTTP_OK, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }
}
