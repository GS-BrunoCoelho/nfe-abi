<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Services;

use InvalidArgumentException;

/**
 * URLs dos Web Services da NF-e ABI por ambiente.
 * Serão atualizadas conforme publicação no Portal Nacional da NF-e ABI.
 */
class SefazUrls
{
    private const PRODUCAO    = 1;
    private const HOMOLOGACAO = 2;

    private const URLS = [
        self::PRODUCAO => [
            'autorizacao'      => 'https://nfe.fazenda.gov.br/NFeABIRecepcao/NFeABIRecepcao.asmx',
            'consultaProtocolo'=> 'https://nfe.fazenda.gov.br/NFeABIConsulta/NFeABIConsulta.asmx',
            'statusServico'    => 'https://nfe.fazenda.gov.br/NFeABIStatusServico/NFeABIStatusServico.asmx',
            'recepcaoEvento'   => 'https://nfe.fazenda.gov.br/NFeABIRecepcaoEvento/NFeABIRecepcaoEvento.asmx',
        ],
        self::HOMOLOGACAO => [
            'autorizacao'      => 'https://hom.nfe.fazenda.gov.br/NFeABIRecepcao/NFeABIRecepcao.asmx',
            'consultaProtocolo'=> 'https://hom.nfe.fazenda.gov.br/NFeABIConsulta/NFeABIConsulta.asmx',
            'statusServico'    => 'https://hom.nfe.fazenda.gov.br/NFeABIStatusServico/NFeABIStatusServico.asmx',
            'recepcaoEvento'   => 'https://hom.nfe.fazenda.gov.br/NFeABIRecepcaoEvento/NFeABIRecepcaoEvento.asmx',
        ],
    ];

    public function __construct(private readonly int $ambiente) {}

    public function autorizacao(): string
    {
        return $this->get('autorizacao');
    }

    public function consultaProtocolo(): string
    {
        return $this->get('consultaProtocolo');
    }

    public function statusServico(): string
    {
        return $this->get('statusServico');
    }

    public function recepcaoEvento(): string
    {
        return $this->get('recepcaoEvento');
    }

    private function get(string $service): string
    {
        if (!isset(self::URLS[$this->ambiente][$service])) {
            throw new InvalidArgumentException("Ambiente inválido: {$this->ambiente}");
        }

        return self::URLS[$this->ambiente][$service];
    }
}
