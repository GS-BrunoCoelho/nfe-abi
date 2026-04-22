<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Services;

use NFeABI\NFeABI\Builder\AccessKeyBuilder;
use NFeABI\NFeABI\Builder\NFeABIBuilder;
use NFeABI\NFeABI\Signer\XmlSigner;

class AutorizacaoService
{
    private const VERSAO = '1.00';

    public function __construct(
        private readonly NFeABIBuilder    $builder,
        private readonly AccessKeyBuilder $keyBuilder,
        private readonly XmlSigner        $signer,
        private readonly SoapClient       $soap,
        private readonly SefazUrls        $urls,
        private readonly int              $ambiente
    ) {}

    /**
     * Monta, assina e transmite a NF-e ABI ao SEFAZ.
     * Retorna os dados da resposta de autorização.
     */
    public function autorizar(array $data): array
    {
        $chaveAcesso = $this->keyBuilder->build(
            cUF:          $data['ide']['cUF'],
            dataEmissao:  $data['ide']['dhEmi'],
            cnpjCpf:      $data['emit']['CNPJ'] ?? $data['emit']['CPF'],
            serie:        (int) $data['ide']['serie'],
            nNF:          (int) $data['ide']['nNF'],
            tpEmis:       (int) $data['ide']['tpEmis'],
            tpEmit:       (int) $data['emit']['tpEmit'],
            nSiteAutoriz: (int) ($data['ide']['nSiteAutoriz'] ?? 0),
        );

        $data['chaveAcesso']   = $chaveAcesso;
        $data['ide']['cDV']    = (int) substr($chaveAcesso, -1);
        $data['ide']['tpAmb']  = $this->ambiente;

        $xml = $this->builder->build($data);

        $xml = $this->signer->sign($xml, 'NFeABI' . $chaveAcesso);

        $lote    = $this->wrapLote($xml);
        $retorno = $this->soap->call(
            wsdlUrl:     $this->urls->autorizacao(),
            method:      'nfeAutorizacaoLote',
            xmlBody:     $lote,
            versaoDados: self::VERSAO
        );

        return $this->parseResponse($retorno, $chaveAcesso);
    }

    private function wrapLote(string $nfeXml): string
    {
        $idLote = str_pad((string) random_int(1, 999999999999999), 15, '0', STR_PAD_LEFT);

        return sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<enviNFeABI versao="%s" xmlns="http://www.portalfiscal.inf.br/nfeabi">'
            . '<idLote>%s</idLote>'
            . '<indSinc>1</indSinc>'
            . '%s'
            . '</enviNFeABI>',
            self::VERSAO,
            $idLote,
            $nfeXml
        );
    }

    private function parseResponse(string $xml, string $chaveAcesso): array
    {
        $dom = new \DOMDocument();
        $dom->loadXML($xml);

        $cStat   = $dom->getElementsByTagName('cStat')->item(0)?->textContent   ?? '';
        $xMotivo = $dom->getElementsByTagName('xMotivo')->item(0)?->textContent ?? '';
        $nProt   = $dom->getElementsByTagName('nProt')->item(0)?->textContent   ?? '';
        $dhRecbto= $dom->getElementsByTagName('dhRecbto')->item(0)?->textContent ?? '';

        return [
            'autorizado'  => $cStat === '100',
            'chaveAcesso' => $chaveAcesso,
            'cStat'       => $cStat,
            'xMotivo'     => $xMotivo,
            'nProt'       => $nProt,
            'dhRecbto'    => $dhRecbto,
        ];
    }
}
