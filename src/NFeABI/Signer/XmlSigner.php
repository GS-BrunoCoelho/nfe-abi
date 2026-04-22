<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Signer;

use DOMDocument;
use DOMElement;
use NFeABI\Certificate\CertificateReader;
use RuntimeException;

/**
 * Assina XML conforme XMLDSig (Enveloped, RSA-SHA1, C14N).
 * Padrão exigido pelo MOC NF-e ABI – Visão Geral, seção 4.2.3.
 */
class XmlSigner
{
    private const C14N      = 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315';
    private const ENVELOPED = 'http://www.w3.org/2000/09/xmldsig#enveloped-signature';
    private const SHA1      = 'http://www.w3.org/2000/09/xmldsig#sha1';
    private const RSA_SHA1  = 'http://www.w3.org/2000/09/xmldsig#rsa-sha1';
    private const XMLDSIG   = 'http://www.w3.org/2000/09/xmldsig#';

    public function __construct(private readonly CertificateReader $certificate) {}

    /**
     * Assina o XML na tag identificada por $tagId (atributo Id).
     * Retorna o XML assinado como string.
     */
    public function sign(string $xml, string $tagId): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput       = false;

        if (!$dom->loadXML($xml)) {
            throw new RuntimeException('XML inválido para assinatura.');
        }

        $tagElement = $this->findElementById($dom, $tagId);

        $digestValue    = $this->calculateDigest($tagElement);
        $signatureValue = $this->calculateSignature($tagId, $digestValue);
        $certBase64     = $this->certificate->getCertificateBase64();

        $signature = $this->buildSignatureNode($dom, $tagId, $digestValue, $signatureValue, $certBase64);

        $tagElement->appendChild($signature);

        return $dom->saveXML() ?: throw new RuntimeException('Falha ao serializar XML assinado.');
    }

    private function findElementById(DOMDocument $dom, string $id): DOMElement
    {
        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query("//*[@Id='{$id}']");

        if ($nodes === false || $nodes->length === 0) {
            throw new RuntimeException("Tag com Id='{$id}' não encontrada no XML.");
        }

        /** @var DOMElement $element */
        $element = $nodes->item(0);
        return $element;
    }

    private function calculateDigest(DOMElement $element): string
    {
        $c14n = $element->C14N();
        return base64_encode(sha1($c14n, true));
    }

    private function calculateSignature(string $tagId, string $digestValue): string
    {
        $signedInfo = $this->buildSignedInfoXml($tagId, $digestValue);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($signedInfo);

        $c14nSignedInfo = $dom->documentElement->C14N();

        $privateKey = openssl_pkey_get_private($this->certificate->getPrivateKey());

        if ($privateKey === false) {
            throw new RuntimeException('Falha ao carregar chave privada do certificado.');
        }

        openssl_sign($c14nSignedInfo, $signature, $privateKey, OPENSSL_ALGO_SHA1);

        return base64_encode($signature);
    }

    private function buildSignedInfoXml(string $tagId, string $digestValue): string
    {
        $ns        = self::XMLDSIG;
        $c14n      = self::C14N;
        $rsaSha1   = self::RSA_SHA1;
        $enveloped = self::ENVELOPED;
        $sha1      = self::SHA1;

        return <<<XML
        <SignedInfo xmlns="{$ns}">
          <CanonicalizationMethod Algorithm="{$c14n}"/>
          <SignatureMethod Algorithm="{$rsaSha1}"/>
          <Reference URI="#{$tagId}">
            <Transforms>
              <Transform Algorithm="{$enveloped}"/>
              <Transform Algorithm="{$c14n}"/>
            </Transforms>
            <DigestMethod Algorithm="{$sha1}"/>
            <DigestValue>{$digestValue}</DigestValue>
          </Reference>
        </SignedInfo>
        XML;
    }

    private function buildSignatureNode(
        DOMDocument $dom,
        string $tagId,
        string $digestValue,
        string $signatureValue,
        string $certBase64
    ): DOMElement {
        $ns = self::XMLDSIG;

        $signature      = $dom->createElementNS($ns, 'Signature');
        $signedInfo     = $dom->createElementNS($ns, 'SignedInfo');
        $canonMethod    = $dom->createElementNS($ns, 'CanonicalizationMethod');
        $canonMethod->setAttribute('Algorithm', self::C14N);
        $sigMethod      = $dom->createElementNS($ns, 'SignatureMethod');
        $sigMethod->setAttribute('Algorithm', self::RSA_SHA1);
        $reference      = $dom->createElementNS($ns, 'Reference');
        $reference->setAttribute('URI', "#{$tagId}");
        $transforms     = $dom->createElementNS($ns, 'Transforms');
        $transform1     = $dom->createElementNS($ns, 'Transform');
        $transform1->setAttribute('Algorithm', self::ENVELOPED);
        $transform2     = $dom->createElementNS($ns, 'Transform');
        $transform2->setAttribute('Algorithm', self::C14N);
        $digestMethod   = $dom->createElementNS($ns, 'DigestMethod');
        $digestMethod->setAttribute('Algorithm', self::SHA1);
        $digestVal      = $dom->createElementNS($ns, 'DigestValue');
        $digestVal->appendChild($dom->createTextNode($digestValue));

        $transforms->appendChild($transform1);
        $transforms->appendChild($transform2);
        $reference->appendChild($transforms);
        $reference->appendChild($digestMethod);
        $reference->appendChild($digestVal);
        $signedInfo->appendChild($canonMethod);
        $signedInfo->appendChild($sigMethod);
        $signedInfo->appendChild($reference);

        $sigValue = $dom->createElementNS($ns, 'SignatureValue');
        $sigValue->appendChild($dom->createTextNode($signatureValue));

        $keyInfo  = $dom->createElementNS($ns, 'KeyInfo');
        $x509Data = $dom->createElementNS($ns, 'X509Data');
        $x509Cert = $dom->createElementNS($ns, 'X509Certificate');
        $x509Cert->appendChild($dom->createTextNode($certBase64));
        $x509Data->appendChild($x509Cert);
        $keyInfo->appendChild($x509Data);

        $signature->appendChild($signedInfo);
        $signature->appendChild($sigValue);
        $signature->appendChild($keyInfo);

        return $signature;
    }
}
