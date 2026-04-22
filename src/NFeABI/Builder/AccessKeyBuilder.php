<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Builder;

use InvalidArgumentException;

/**
 * Gera e valida a Chave de Acesso da NF-e ABI (44 dígitos).
 * Estrutura: cUF(2) + AAMM(4) + CNPJ/CPF(14) + mod(2) + serie(3) + nNF(9) + tpEmis(1) + tpEmit(1) + nSiteAutoriz(1) + cNF(6) + cDV(1)
 */
class AccessKeyBuilder
{
    public function build(
        int    $cUF,
        string $dataEmissao,
        string $cnpjCpf,
        int    $serie,
        int    $nNF,
        int    $tpEmis,
        int    $tpEmit,
        int    $nSiteAutoriz = 0,
        ?int   $cNF = null
    ): string {
        $aamm  = substr($dataEmissao, 2, 2) . substr($dataEmissao, 5, 2);
        $cNF   = $cNF ?? random_int(100000, 999999);
        $doc   = str_pad(preg_replace('/\D/', '', $cnpjCpf) ?? '', 14, '0', STR_PAD_LEFT);

        $key = sprintf(
            '%02d%s%s77%03d%09d%d%d%d%06d',
            $cUF,
            $aamm,
            $doc,
            $serie,
            $nNF,
            $tpEmis,
            $tpEmit,
            $nSiteAutoriz,
            $cNF
        );

        if (strlen($key) !== 43) {
            throw new InvalidArgumentException(
                "Chave parcial com tamanho inválido: " . strlen($key) . " (esperado 43)."
            );
        }

        return $key . $this->calcDV($key);
    }

    public function calcDV(string $key43): int
    {
        $weights = [2, 3, 4, 5, 6, 7, 8, 9];
        $sum     = 0;
        $digits  = str_split(strrev($key43));

        foreach ($digits as $i => $digit) {
            $sum += (int) $digit * $weights[$i % 8];
        }

        $remainder = $sum % 11;
        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
