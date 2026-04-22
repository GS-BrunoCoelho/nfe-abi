<?php

declare(strict_types=1);

namespace NFeABI\Http\Controllers;

use NFeABI\NFeABI\Services\StatusService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class StatusController
{
    public function __construct(private readonly StatusService $status) {}

    public function sefaz(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $result = $this->status->consultar();

        $response->getBody()->write((string) json_encode($result));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
