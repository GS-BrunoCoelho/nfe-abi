<?php

declare(strict_types=1);

namespace NFeABI\Tests\Unit;

use NFeABI\NFeABI\Builder\AccessKeyBuilder;
use PHPUnit\Framework\TestCase;

class AccessKeyBuilderTest extends TestCase
{
    private AccessKeyBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new AccessKeyBuilder();
    }

    public function testChaveTemQuarentaEQuatroDigitos(): void
    {
        $chave = $this->builder->build(
            cUF: 35,
            dataEmissao: '2025-11-15',
            cnpjCpf: '12345678000195',
            serie: 1,
            nNF: 1,
            tpEmis: 1,
            tpEmit: 1,
            nSiteAutoriz: 0,
            cNF: 123456
        );

        $this->assertSame(44, strlen($chave));
    }

    public function testModeloSempre77(): void
    {
        $chave = $this->builder->build(35, '2025-11-15', '12345678000195', 1, 1, 1, 1);

        $this->assertSame('77', substr($chave, 20, 2));
    }

    public function testDigitoVerificador(): void
    {
        $chave = $this->builder->build(35, '2025-11-15', '12345678000195', 1, 1, 1, 1, 0, 123456);

        $key43 = substr($chave, 0, 43);
        $dv    = $this->builder->calcDV($key43);

        $this->assertSame((int) substr($chave, -1), $dv);
    }
}
