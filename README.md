# nfe-abi

API REST para emissão da **NF-e de Alienação de Bens Imóveis (Modelo 77)**, instituída pela Lei Complementar 214/2025 (reforma tributária).

A API é **100% stateless** — não persiste XMLs emitidos. O consumidor é responsável por armazenar os documentos autorizados retornados pelo SEFAZ.

---

## Sobre o projeto

| Item | Detalhe |
|---|---|
| Documento fiscal | NF-e ABI — Modelo 77 |
| Leiaute | MOC Anexo I v2.00 (Março/2026) |
| Tributos | IBS (UF + Município) e CBS |
| Comunicação | SOAP 1.2 + TLS 1.2 com autenticação mútua |
| Assinatura | XMLDSig Enveloped — RSA-SHA1 + C14N |
| Certificado | ICP-Brasil A1 (`.pfx`) ou A3 |
| Framework | Slim 4 + PHP-DI 7 |
| PHP | 8.2+ |

---

## Estrutura de pastas

```
nfe-abi/
├── bootstrap/
│   └── app.php               # Inicialização do Slim, DI container e rotas
├── docker/
│   ├── nginx/
│   │   └── default.conf      # Configuração Nginx → PHP-FPM
│   └── php/
│       └── php.ini           # Configurações PHP (timezone, limites)
├── public/
│   └── index.php             # Entry point da aplicação
├── schemas/                  # XSDs oficiais da SEFAZ (a adicionar quando publicados)
├── src/
│   ├── Certificate/
│   │   └── CertificateReader.php     # Leitura do certificado .pfx (A1)
│   ├── Config/
│   │   ├── app.php                   # Configurações centrais
│   │   ├── container.php             # Bindings do PHP-DI
│   │   └── routes.php                # Definição das rotas REST
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── NFeABIController.php  # POST autorizar, GET consultar, POST cancelar
│   │   │   └── StatusController.php  # GET status do serviço SEFAZ
│   │   └── Middleware/               # (autenticação, rate limit — a implementar)
│   └── NFeABI/
│       ├── Builder/
│       │   ├── AccessKeyBuilder.php  # Geração da chave de acesso (44 dígitos) e DV módulo 11
│       │   └── NFeABIBuilder.php     # Construção do XML grupos A–ZX (MOC v2.00)
│       ├── Events/
│       │   └── CancelamentoService.php  # Evento de cancelamento (tpEvento 110111)
│       ├── Services/
│       │   ├── AutorizacaoService.php   # Orquestra build → sign → transmit
│       │   ├── ConsultaService.php      # nfeConsultaNF
│       │   ├── StatusService.php        # nfeStatusServicoNF
│       │   ├── SefazUrls.php            # URLs dos WS por ambiente
│       │   └── SoapClient.php           # SOAP 1.2 com mTLS
│       ├── Signer/
│       │   └── XmlSigner.php            # Assinatura XMLDSig (RSA-SHA1 + C14N)
│       └── Validator/
│           └── SchemaValidator.php      # Validação XSD (ativa quando schemas forem publicados)
├── storage/
│   └── certificates/         # Certificados digitais — NUNCA versionar
├── tests/
│   ├── Integration/          # Testes contra ambiente de homologação SEFAZ
│   └── Unit/
│       └── AccessKeyBuilderTest.php
├── .env.example
├── composer.json
├── docker-compose.yml
├── Dockerfile
└── phpunit.xml
```

---

## Pré-requisitos

- Docker + Docker Compose
- Certificado digital ICP-Brasil A1 (arquivo `.pfx`)

---

## Configuração

```bash
# 1. Copiar e ajustar variáveis de ambiente
cp .env.example .env
```

Editar o `.env`:

```dotenv
APP_ENV=development
APP_DEBUG=true

# 1=Produção  2=Homologação
SEFAZ_AMBIENTE=2

# Caminho absoluto dentro do container
CERT_PATH=/var/www/nfe-abi/storage/certificates/certificado.pfx
CERT_PASSWORD=senha_do_certificado

NFE_ABI_VERSAO=1.00
```

```bash
# 2. Colocar o certificado na pasta correta (nunca versionar)
cp /caminho/do/certificado.pfx storage/certificates/
```

---

## Executar

```bash
# Subir os containers (nginx na porta 8080)
docker compose up -d

# Acompanhar logs
docker compose logs -f app

# Parar
docker compose down
```

A API estará disponível em `http://localhost:8080`.

---

## Endpoints

| Método | Rota | Descrição |
|---|---|---|
| `GET` | `/status` | Consulta status do serviço SEFAZ |
| `POST` | `/nfe-abi/autorizar` | Emite e autoriza uma NF-e ABI |
| `GET` | `/nfe-abi/consultar/{chave}` | Consulta situação de uma NF-e pelo chave de acesso |
| `POST` | `/nfe-abi/cancelar` | Cancela uma NF-e ABI autorizada |

### POST `/nfe-abi/autorizar`

Corpo da requisição: JSON com os grupos do leiaute MOC v2.00.

Campos obrigatórios de alto nível:

```json
{
  "ide":        { ... },
  "emit":       { ... },
  "transmit":   [ { ... } ],
  "adquirente": [ { ... } ],
  "imovel":     { ... },
  "infOper":    { ... },
  "gInfTrib":   { ... },
  "total":      { ... },
  "pag":        { ... },
  "infRespTec": { ... }
}
```

Resposta de sucesso (`200`):

```json
{
  "autorizado": true,
  "chaveAcesso": "35251112345678000195770010000000011000001234",
  "cStat": "100",
  "xMotivo": "Autorizado o uso da NF-e",
  "nProt": "135250000000001",
  "dhRecbto": "2025-11-15T10:30:00-03:00"
}
```

### POST `/nfe-abi/cancelar`

```json
{
  "chaveAcesso": "35251112345678000195770010000000011000001234",
  "nProt": "135250000000001",
  "xJust": "Cancelamento a pedido do emitente por erro no valor.",
  "cnpjEmit": "12345678000195"
}
```

---

## Testes

```bash
# Rodar testes unitários via Docker
docker compose run --rm app php vendor/bin/phpunit tests/Unit

# Ou com a imagem PHP diretamente
docker run --rm -v "$(pwd)":/app -w /app php:8.2-cli php vendor/bin/phpunit
```

---

## Leiaute implementado (MOC Anexo I v2.00)

| Grupo | Tag XML | Descrição |
|---|---|---|
| A | `infNFeABI` | Dados gerais e identificador para assinatura |
| B | `ide` | Identificação: UF, série, número, modalidade, natureza |
| BA | `NFref` | Documentos fiscais referenciados (0-500) |
| C | `emit` | Identificação do emitente |
| E | `transmit` | Transmitentes/vendedores (1-99) |
| F | `adquirente` | Adquirentes/compradores (1-99) |
| G | `imovel` | Identificação do imóvel (cadastro, espécie, endereço, área) |
| GA | `autXML` | Autorizações de acesso ao XML (0-10) |
| H | `infOper` | Operação: proporção, torna, redutor de ajuste, instrumento, corretagem |
| U | `gInfTrib` | Tributação IBS/CBS: CST, cClassTrib, alíquotas, base de cálculo |
| W | `total` | Totais: vBC, vIBSUF, vIBSMun, vCBS, vNF |
| Y | `pag` | Detalhes de pagamento (meio, valor, parcelas) |
| Z | `infAdic` | Informações adicionais (0-1) |
| ZD | `infRespTec` | Responsável técnico pelo sistema emissor |
| ZX | `infNFeSupl` | QR Code e URL de consulta (fora da assinatura) |
| ZZ | `Signature` | Assinatura XMLDSig (adicionada pelo `XmlSigner`) |

---

## Observações

- Os schemas XSD oficiais ainda não foram publicados pela SEFAZ. A validação via `SchemaValidator` está preparada mas inativa — basta adicionar os arquivos em `schemas/` quando disponíveis.
- URLs dos Web Services serão atualizadas em `SefazUrls.php` conforme publicação no Portal Nacional da NF-e ABI.
- O evento de **Pagamento de Parcela** (aplicável a vendas na planta com `indIncorpLote=1`) está documentado no leiaute mas ainda não implementado como serviço separado.
