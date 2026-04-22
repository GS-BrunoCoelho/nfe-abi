<?php

declare(strict_types=1);

namespace NFeABI\Http\Controllers;

use NFeABI\NFeABI\Events\CancelamentoService;
use NFeABI\NFeABI\Services\AutorizacaoService;
use NFeABI\NFeABI\Services\ConsultaService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class NFeABIController
{
    public function __construct(
        private readonly AutorizacaoService  $autorizacao,
        private readonly ConsultaService     $consulta,
        private readonly CancelamentoService $cancelamento
    ) {}

    public function autorizar(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();

        $result = $this->autorizacao->autorizar($data);

        $response->getBody()->write((string) json_encode($result));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['autorizado'] ? 200 : 422);
    }

    public function consultar(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $chave = $args['chave'] ?? '';

        $result = $this->consulta->consultar($chave);

        $response->getBody()->write((string) json_encode($result));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function cancelar(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();

        $result = $this->cancelamento->cancelar(
            chaveAcesso: $data['chaveAcesso'],
            nProt:       $data['nProt'],
            xJust:       $data['xJust'],
            cnpjEmit:    $data['cnpjEmit']
        );

        $response->getBody()->write((string) json_encode($result));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}
