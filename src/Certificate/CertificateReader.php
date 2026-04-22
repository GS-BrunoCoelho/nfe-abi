<?php

declare(strict_types=1);

namespace NFeABI\Certificate;

use RuntimeException;

class CertificateReader
{
    private string $certPath;
    private string $password;
    private ?array $parsed = null;

    public function __construct(string $certPath, string $password)
    {
        $this->certPath = $certPath;
        $this->password = $password;
    }

    public function getPrivateKey(): string
    {
        return $this->parse()['pkey'];
    }

    public function getCertificate(): string
    {
        return $this->parse()['cert'];
    }

    /**
     * Retorna o certificado em Base64 puro (sem headers PEM), para uso na tag X509Certificate.
     */
    public function getCertificateBase64(): string
    {
        $cert = $this->getCertificate();
        $cert = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s/', '', $cert);
        return $cert ?? '';
    }

    /**
     * Retorna o caminho e senha para uso com SoapClient (local_cert / passphrase).
     */
    public function getPemPath(): string
    {
        $parsed = $this->parse();

        $pemFile = sys_get_temp_dir() . '/nfe_abi_cert_' . md5($this->certPath) . '.pem';

        if (!file_exists($pemFile)) {
            file_put_contents($pemFile, $parsed['cert'] . $parsed['pkey']);
            chmod($pemFile, 0600);
        }

        return $pemFile;
    }

    private function parse(): array
    {
        if ($this->parsed !== null) {
            return $this->parsed;
        }

        if (!file_exists($this->certPath)) {
            throw new RuntimeException("Certificado não encontrado: {$this->certPath}");
        }

        $pfx = file_get_contents($this->certPath);

        if (!openssl_pkcs12_read($pfx, $certs, $this->password)) {
            throw new RuntimeException('Falha ao ler o certificado. Verifique a senha.');
        }

        $this->parsed = [
            'cert' => $certs['cert'],
            'pkey' => $certs['pkey'],
        ];

        return $this->parsed;
    }
}
