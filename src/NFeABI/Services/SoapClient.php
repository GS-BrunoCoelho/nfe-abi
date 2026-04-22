<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Services;

use NFeABI\Certificate\CertificateReader;
use RuntimeException;
use SoapClient as NativeSoapClient;
use SoapHeader;

/**
 * Wrapper do SoapClient nativo configurado para mTLS (certificado ICP-Brasil).
 * Padrão SOAP 1.2, Document/Literal conforme MOC Visão Geral seção 4.2.2.
 */
class SoapClient
{
    private int $timeout;

    public function __construct(
        private readonly CertificateReader $certificate,
        int $timeout = 30
    ) {
        $this->timeout = $timeout;
    }

    public function call(string $wsdlUrl, string $method, string $xmlBody, string $versaoDados): string
    {
        $options = $this->buildOptions();

        $client = new NativeSoapClient($wsdlUrl, $options);

        $header = new SoapHeader(
            'http://www.portalfiscal.inf.br/nfe/wsdl/' . $method,
            'nfeCabecMsg',
            ['cUF' => '00', 'versaoDados' => $versaoDados]
        );

        $client->__setSoapHeaders([$header]);

        $response = $client->__soapCall($method, [
            'nfeDadosMsg' => new \SoapVar($xmlBody, XSD_ANYXML),
        ]);

        if ($response === false) {
            throw new RuntimeException("Sem resposta do Web Service: {$method}");
        }

        return is_string($response) ? $response : (string) $response;
    }

    private function buildOptions(): array
    {
        $pemPath = $this->certificate->getPemPath();

        return [
            'local_cert'        => $pemPath,
            'passphrase'        => '',
            'soap_version'      => SOAP_1_2,
            'trace'             => true,
            'exceptions'        => true,
            'connection_timeout'=> $this->timeout,
            'stream_context'    => stream_context_create([
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ]),
            'encoding' => 'UTF-8',
            'cache_wsdl' => WSDL_CACHE_NONE,
        ];
    }
}
