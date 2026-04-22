<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Services;

class StatusService
{
    public function __construct(
        private readonly SoapClient $soap,
        private readonly SefazUrls  $urls,
        private readonly int        $ambiente
    ) {}

    public function consultar(): array
    {
        $xml = sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<consStatServ versao="1.00" xmlns="http://www.portalfiscal.inf.br/nfeabi">'
            . '<tpAmb>%d</tpAmb>'
            . '<cUF>00</cUF>'
            . '<xServ>STATUS</xServ>'
            . '</consStatServ>',
            $this->ambiente
        );

        $response = $this->soap->call(
            wsdlUrl:     $this->urls->statusServico(),
            method:      'nfeStatusServicoNF',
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
            'cStat'    => $dom->getElementsByTagName('cStat')->item(0)?->textContent ?? '',
            'xMotivo'  => $dom->getElementsByTagName('xMotivo')->item(0)?->textContent ?? '',
            'dhRetorno'=> $dom->getElementsByTagName('dhRetorno')->item(0)?->textContent ?? '',
            'tMed'     => $dom->getElementsByTagName('tMed')->item(0)?->textContent ?? '',
        ];
    }
}
