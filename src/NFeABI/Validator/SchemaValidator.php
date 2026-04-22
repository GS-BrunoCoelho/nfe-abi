<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Validator;

use DOMDocument;
use RuntimeException;

class SchemaValidator
{
    public function __construct(private readonly string $schemasDir) {}

    /**
     * Valida o XML contra o schema XSD informado.
     *
     * @throws RuntimeException se inválido, com os erros detalhados.
     */
    public function validate(string $xml, string $schemaFile): void
    {
        $schemaPath = $this->schemasDir . DIRECTORY_SEPARATOR . $schemaFile;

        if (!file_exists($schemaPath)) {
            throw new RuntimeException("Schema não encontrado: {$schemaPath}");
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;

        if (!$dom->loadXML($xml)) {
            throw new RuntimeException('XML malformado, não foi possível fazer o parse.');
        }

        libxml_use_internal_errors(true);

        if (!$dom->schemaValidate($schemaPath)) {
            $errors  = libxml_get_errors();
            libxml_clear_errors();

            $messages = array_map(
                fn(\LibXMLError $e) => trim($e->message) . ' (linha ' . $e->line . ')',
                $errors
            );

            throw new RuntimeException(
                'Validação XSD falhou: ' . implode('; ', $messages)
            );
        }

        libxml_clear_errors();
    }
}
