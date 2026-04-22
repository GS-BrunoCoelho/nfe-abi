<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Events;

use NFeABI\NFeABI\Services\SefazUrls;
use NFeABI\NFeABI\Services\SoapClient;
use NFeABI\NFeABI\Signer\XmlSigner;

class CancelamentoService
{
    private const TP_EVENTO = '110111';
    private const VERSAO    = '1.00';

    public function __construct(
        private readonly XmlSigner  $signer,
        private readonly SoapClient $soap,
        private readonly SefazUrls  $urls,
        private readonly int        $ambiente
    ) {}

    /**
     * Envia evento de cancelamento de NF-e ABI.
     *
     * @param string $chaveAcesso Chave de acesso de 44 dígitos
     * @param string $nProt       Número do protocolo de autorização
     * @param string $xJust       Justificativa (15-255 caracteres)
     * @param string $cnpjEmit    CNPJ do emitente
     */
    public function cancelar(string $chaveAcesso, string $nProt, string $xJust, string $cnpjEmit): array
    {
        $dhEvento = (new \DateTimeImmutable())->format('Y-m-d\TH:i:sP');
        $idEvento = 'ID' . self::TP_EVENTO . $chaveAcesso . '01';

        $xml = $this->buildXml($idEvento, $chaveAcesso, $dhEvento, $nProt, $xJust, $cnpjEmit);
        $xml = $this->signer->sign($xml, $idEvento);

        $retorno = $this->soap->call(
            wsdlUrl:     $this->urls->recepcaoEvento(),
            method:      'nfeRecepcaoEvento',
            xmlBody:     $xml,
            versaoDados: self::VERSAO
        );

        return $this->parseResponse($retorno);
    }

    private function buildXml(
        string $idEvento,
        string $chaveAcesso,
        string $dhEvento,
        string $nProt,
        string $xJust,
        string $cnpjEmit
    ): string {
        $cUF     = substr($chaveAcesso, 0, 2);
        $cnpj    = preg_replace('/\D/', '', $cnpjEmit);
        $versao  = self::VERSAO;
        $tpEvt   = self::TP_EVENTO;
        $lote    = $this->loteId();
        $amb     = $this->ambiente;

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <envEvento versao="{$versao}" xmlns="http://www.portalfiscal.inf.br/nfeabi">
          <idLote>{$lote}</idLote>
          <evento versao="{$versao}">
            <infEvento Id="{$idEvento}">
              <cOrgao>{$cUF}</cOrgao>
              <tpAmb>{$amb}</tpAmb>
              <CNPJ>{$cnpj}</CNPJ>
              <chNFe>{$chaveAcesso}</chNFe>
              <dhEvento>{$dhEvento}</dhEvento>
              <tpEvento>{$tpEvt}</tpEvento>
              <nSeqEvento>1</nSeqEvento>
              <verEvento>{$versao}</verEvento>
              <detEvento versao="{$versao}">
                <descEvento>Cancelamento</descEvento>
                <nProt>{$nProt}</nProt>
                <xJust>{$xJust}</xJust>
              </detEvento>
            </infEvento>
          </evento>
        </envEvento>
        XML;
    }

    private function loteId(): string
    {
        return str_pad((string) random_int(1, 999999999999999), 15, '0', STR_PAD_LEFT);
    }

    private function parseResponse(string $xml): array
    {
        $dom = new \DOMDocument();
        $dom->loadXML($xml);

        return [
            'cStat'      => $dom->getElementsByTagName('cStat')->item(0)?->textContent      ?? '',
            'xMotivo'    => $dom->getElementsByTagName('xMotivo')->item(0)?->textContent    ?? '',
            'nProt'      => $dom->getElementsByTagName('nProt')->item(0)?->textContent      ?? '',
            'dhRegEvento'=> $dom->getElementsByTagName('dhRegEvento')->item(0)?->textContent ?? '',
        ];
    }
}
