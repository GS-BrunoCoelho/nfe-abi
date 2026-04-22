<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use NFeABI\Certificate\CertificateReader;
use NFeABI\NFeABI\Builder\AccessKeyBuilder;
use NFeABI\NFeABI\Builder\NFeABIBuilder;
use NFeABI\NFeABI\Events\CancelamentoService;
use NFeABI\NFeABI\Services\AutorizacaoService;
use NFeABI\NFeABI\Services\ConsultaService;
use NFeABI\NFeABI\Services\SefazUrls;
use NFeABI\NFeABI\Services\SoapClient;
use NFeABI\NFeABI\Services\StatusService;
use NFeABI\NFeABI\Signer\XmlSigner;
use Psr\Log\LoggerInterface;

return function (ContainerBuilder $builder): void {
    $builder->addDefinitions([

        LoggerInterface::class => function (): Logger {
            $log = new Logger('nfe-abi');
            $log->pushHandler(new StreamHandler('php://stdout'));
            return $log;
        },

        CertificateReader::class => function (): CertificateReader {
            return new CertificateReader(
                $_ENV['CERT_PATH']     ?? '',
                $_ENV['CERT_PASSWORD'] ?? ''
            );
        },

        XmlSigner::class => \DI\autowire(),

        SefazUrls::class => function (): SefazUrls {
            return new SefazUrls((int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2));
        },

        SoapClient::class => function (CertificateReader $cert): SoapClient {
            return new SoapClient($cert, (int) ($_ENV['SEFAZ_TIMEOUT'] ?? 30));
        },

        AutorizacaoService::class => function (
            NFeABIBuilder    $builder,
            AccessKeyBuilder $keyBuilder,
            XmlSigner        $signer,
            SoapClient       $soap,
            SefazUrls        $urls
        ): AutorizacaoService {
            return new AutorizacaoService(
                $builder,
                $keyBuilder,
                $signer,
                $soap,
                $urls,
                (int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2)
            );
        },

        ConsultaService::class => function (SoapClient $soap, SefazUrls $urls): ConsultaService {
            return new ConsultaService($soap, $urls, (int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2));
        },

        StatusService::class => function (SoapClient $soap, SefazUrls $urls): StatusService {
            return new StatusService($soap, $urls, (int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2));
        },

        CancelamentoService::class => function (
            XmlSigner  $signer,
            SoapClient $soap,
            SefazUrls  $urls
        ): CancelamentoService {
            return new CancelamentoService(
                $signer,
                $soap,
                $urls,
                (int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2)
            );
        },

    ]);
};
