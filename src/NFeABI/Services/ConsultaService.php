<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Services;

class ConsultaService
{
    public function __construct(
        private readonly SoapClient $soap,
        private readonly SefazUrls  $urls,
        private readonly int        $ambiente
    ) {}

    public function consultar(string $chaveAcesso): array
    {
        $xml = sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<consSitNFe versao="1.00" xmlns="http://www.portalfiscal.inf.br/nfeabi">'
            . '<tpAmb>%d</tpAmb>'
            . '<chNFe>%s</chNFe>'
            . '</consSitNFe>',
            $this->ambiente,
            $chaveAcesso
        );

        $response = $this->soap->call(
            wsdlUrl:     $this->urls->consultaProtocolo(),
            method:      'nfeConsultaNF',
            xmlBody:     $xml,
            versaoDados: '1.00'
        );

        return $this->parseResponse($response);
    }

    private function parseResponse(string $responseXml): array
    {
        $dom = new \DOMDocument();
        $dom->loadXML($responseXml);

        return [
            'cStat'   => $dom->getElementsByTagName('cStat')->item(0)?->textContent ?? '',
            'xMotivo' => $dom->getElementsByTagName('xMotivo')->item(0)?->textContent ?? '',
            'nProt'   => $dom->getElementsByTagName('nProt')->item(0)?->textContent ?? '',
            'dhRecbto'=> $dom->getElementsByTagName('dhRecbto')->item(0)?->textContent ?? '',
            'xmlRetorno' => $responseXml,
        ];
    }
}
