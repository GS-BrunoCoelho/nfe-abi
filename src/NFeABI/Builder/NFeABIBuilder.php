<?php

declare(strict_types=1);

namespace NFeABI\NFeABI\Builder;

use DOMDocument;
use DOMElement;

/**
 * Constrói o XML da NF-e ABI conforme MOC Anexo I v2.00 (Março/2026).
 *
 * Grupos implementados:
 *   A  – infNFeABI (raiz)
 *   B  – ide (identificação)
 *   BA – NFref (documentos referenciados)
 *   C  – emit (emitente)
 *   E  – transmit (transmitentes, 1-99)
 *   F  – adquirente (adquirentes, 1-99)
 *   G  – imovel (identificação do imóvel)
 *   GA – autXML (autorizações de acesso)
 *   H  – infOper (informações da operação)
 *   U  – gInfTrib (informações de tributação IBS/CBS)
 *   W  – total (totais da NF-e)
 *   Y  – pag (detalhes de pagamento)
 *   Z  – infAdic (informações adicionais)
 *   ZD – infRespTec (responsável técnico)
 *   ZX – infNFeSupl (QR code – fora da assinatura)
 */
class NFeABIBuilder
{
    private const NS     = 'http://www.portalfiscal.inf.br/nfeabi';
    private const VERSAO = '1.00';

    private DOMDocument $dom;
    private DOMElement  $infNFeABI;

    public function build(array $data): string
    {
        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->preserveWhiteSpace = false;
        $this->dom->formatOutput       = false;

        $root = $this->dom->createElementNS(self::NS, 'NFeABI');
        $this->dom->appendChild($root);

        // Grupo A
        $this->infNFeABI = $this->el('infNFeABI');
        $this->infNFeABI->setAttribute('versao', self::VERSAO);
        $this->infNFeABI->setAttribute('Id', 'NFeABI' . $data['chaveAcesso']);
        $root->appendChild($this->infNFeABI);

        $this->buildGrupoB($data['ide']);
        $this->buildGrupoC($data['emit']);
        $this->buildGrupoE($data['transmit']);
        $this->buildGrupoF($data['adquirente']);

        if (!empty($data['imovel'])) {
            $this->buildGrupoG($data['imovel']);
        }

        if (!empty($data['autXML'])) {
            foreach ($data['autXML'] as $i => $aut) {
                $this->buildGrupoGA($aut, $i + 1);
            }
        }

        $this->buildGrupoH($data['infOper']);
        $this->buildGrupoU($data['gInfTrib']);
        $this->buildGrupoW($data['total']);
        $this->buildGrupoY($data['pag']);

        if (!empty($data['infAdic'])) {
            $this->buildGrupoZ($data['infAdic']);
        }

        $this->buildGrupoZD($data['infRespTec']);

        // ZX fica fora do infNFeABI (não entra na assinatura)
        if (!empty($data['infNFeSupl'])) {
            $this->buildGrupoZX($root, $data['infNFeSupl']);
        }

        return $this->dom->saveXML() ?: '';
    }

    // -------------------------------------------------------------------------
    // Grupo B – Identificação da NF-e ABI
    // -------------------------------------------------------------------------

    private function buildGrupoB(array $ide): void
    {
        $g = $this->el('ide');

        $this->add($g, 'cUF',   str_pad((string) $ide['cUF'], 2, '0', STR_PAD_LEFT));
        $this->add($g, 'cNF',   str_pad((string) $ide['cNF'], 6, '0', STR_PAD_LEFT));
        $this->add($g, 'mod',   '77');
        $this->add($g, 'serie', str_pad((string) $ide['serie'], 3, '0', STR_PAD_LEFT));
        $this->add($g, 'nNF',   (string) $ide['nNF']);
        $this->add($g, 'dhEmi', $ide['dhEmi']);
        $this->add($g, 'tpImp', (string) $ide['tpImp']);

        // Grupo B09 gModNat
        $gModNat = $this->el('gModNat');
        $this->add($gModNat, 'modOper', str_pad((string) $ide['modOper'], 2, '0', STR_PAD_LEFT));
        $this->add($gModNat, 'natOper', str_pad((string) $ide['natOper'], 2, '0', STR_PAD_LEFT));
        $this->add($gModNat, 'detOper', str_pad((string) $ide['detOper'], 2, '0', STR_PAD_LEFT));
        $g->appendChild($gModNat);

        $this->add($g, 'tpEmis',      (string) $ide['tpEmis']);
        $this->add($g, 'nSiteAutoriz',(string) ($ide['nSiteAutoriz'] ?? 0));
        $this->add($g, 'cDV',         (string) $ide['cDV']);
        $this->add($g, 'tpAmb',       (string) $ide['tpAmb']);
        $this->add($g, 'finNFe',      (string) $ide['finNFe']);
        $this->add($g, 'procEmi',     (string) $ide['procEmi']);
        $this->add($g, 'verProc',     $ide['verProc']);

        // Grupo B20 gCont (contingência – opcional)
        if (!empty($ide['gCont'])) {
            $gCont = $this->el('gCont');
            $this->add($gCont, 'dhCont', $ide['gCont']['dhCont']);
            $this->add($gCont, 'xJust',  $ide['gCont']['xJust']);
            $g->appendChild($gCont);
        }

        // Grupo BA – NFref (0-500)
        foreach ($ide['NFref'] ?? [] as $ref) {
            $nfRef = $this->el('NFref');
            $this->add($nfRef, 'refNFeABI', $ref);
            $g->appendChild($nfRef);
        }

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo C – Emitente
    // -------------------------------------------------------------------------

    private function buildGrupoC(array $emit): void
    {
        $g = $this->el('emit');

        $this->addDoc($g, $emit);
        $this->add($g, 'xNome', $emit['xNome']);
        if (!empty($emit['xFant'])) {
            $this->add($g, 'xFant', $emit['xFant']);
        }

        $ender = $this->el('enderEmit');
        $this->buildEndereco($ender, $emit['enderEmit']);
        $g->appendChild($ender);

        $this->add($g, 'tpEmit', str_pad((string) $emit['tpEmit'], 2, '0', STR_PAD_LEFT));
        $this->add($g, 'tpIMF',  (string) $emit['tpIMF']);

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo E – Transmitentes (1-99)
    // -------------------------------------------------------------------------

    private function buildGrupoE(array $transmitentes): void
    {
        foreach ($transmitentes as $i => $t) {
            $g = $this->el('transmit');
            $g->setAttribute('nTransmit', (string) ($i + 1));

            // E02 indDeclarante (não abrir para modOper=2)
            if (isset($t['indDeclarante'])) {
                $this->add($g, 'indDeclarante', (string) $t['indDeclarante']);
            }

            $this->addDoc($g, $t);
            $this->add($g, 'xNome', $t['xNome']);

            // E06 enderTransmit (obrigatório quando indDeclarante=1)
            if (!empty($t['enderTransmit'])) {
                $ender = $this->el('enderTransmit');
                $this->buildEndereco($ender, $t['enderTransmit']);
                $g->appendChild($ender);
            }

            $this->add($g, 'pTransIndiv', $this->dec($t['pTransIndiv'], 4));
            $this->add($g, 'indContrib',  (string) $t['indContrib']);

            $this->infNFeABI->appendChild($g);
        }
    }

    // -------------------------------------------------------------------------
    // Grupo F – Adquirentes (1-99)
    // -------------------------------------------------------------------------

    private function buildGrupoF(array $adquirentes): void
    {
        foreach ($adquirentes as $i => $a) {
            $g = $this->el('adquirente');
            $g->setAttribute('nAdquir', (string) ($i + 1));

            // F02 indDeclarante (somente modOper=2)
            if (isset($a['indDeclarante'])) {
                $this->add($g, 'indDeclarante', (string) $a['indDeclarante']);
            }

            $this->addDoc($g, $a);
            $this->add($g, 'xNome', $a['xNome']);

            $ender = $this->el('enderAdquirente');
            $this->buildEndereco($ender, $a['enderAdquirente']);
            $g->appendChild($ender);

            // F18 pAquisição (condicional conforme cClassTrib)
            if (isset($a['pAquisicao'])) {
                $this->add($g, 'pAquisição', $this->dec($a['pAquisicao'], 4));
            }

            $this->add($g, 'indContrib', (string) $a['indContrib']);

            // F20 gCredIndiv (somente indContrib=1)
            if (!empty($a['gCredIndiv'])) {
                $gCred = $this->el('gCredIndiv');
                $this->add($gCred, 'vCredIBSIndiv', $this->dec($a['gCredIndiv']['vCredIBSIndiv'], 2));
                $this->add($gCred, 'vCredCBSIndiv', $this->dec($a['gCredIndiv']['vCredCBSIndiv'], 2));
                $g->appendChild($gCred);
            }

            $this->infNFeABI->appendChild($g);
        }
    }

    // -------------------------------------------------------------------------
    // Grupo G – Imóvel (0-1)
    // -------------------------------------------------------------------------

    private function buildGrupoG(array $imovel): void
    {
        $g = $this->el('imovel');

        $this->add($g, 'tipo', (string) $imovel['tipo']);

        // G03 cadastro
        $cad = $this->el('cadastro');
        if (!empty($imovel['cadastro']['cCIB']))    $this->add($cad, 'cCIB',    $imovel['cadastro']['cCIB']);
        if (isset($imovel['cadastro']['indIPTU']))   $this->add($cad, 'indIPTU', (string) $imovel['cadastro']['indIPTU']);
        if (!empty($imovel['cadastro']['nIptu']))    $this->add($cad, 'nIptu',   $imovel['cadastro']['nIptu']);
        if (isset($imovel['cadastro']['indIncra']))  $this->add($cad, 'indIncra',(string) $imovel['cadastro']['indIncra']);
        if (!empty($imovel['cadastro']['nIncra']))   $this->add($cad, 'nIncra',  $imovel['cadastro']['nIncra']);
        $g->appendChild($cad);

        $this->add($g, 'espImovel', str_pad((string) $imovel['espImovel'], 2, '0', STR_PAD_LEFT));
        if (!empty($imovel['xOutrosEspecies'])) {
            $this->add($g, 'xOutrosEspecies', $imovel['xOutrosEspecies']);
        }

        // G11 enquadramento (condicional conforme cClassTrib)
        if (isset($imovel['enquadramento'])) {
            $this->add($g, 'enquadramento', (string) $imovel['enquadramento']);
        }

        // G12 enderImovel
        $ender = $this->el('enderImovel');
        $this->buildEndereco($ender, $imovel['enderImovel']);
        $g->appendChild($ender);

        if (!empty($imovel['obsLocalImovel'])) {
            $this->add($g, 'obsLocalImovel', $imovel['obsLocalImovel']);
        }

        // G24 areaTotal (condicional conforme cClassTrib)
        if (isset($imovel['areaTotal'])) {
            $this->add($g, 'areaTotal',  $this->dec($imovel['areaTotal'], 2));
            $this->add($g, 'uAreaTotal', $imovel['uAreaTotal']);
        }

        if (!empty($imovel['cartorioRegistro'])) {
            $this->add($g, 'cartorioRegistro', $imovel['cartorioRegistro']);
        }
        if (!empty($imovel['matricTransc'])) {
            $this->add($g, 'matricTransc', $imovel['matricTransc']);
        }

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo GA – Autorizações XML (0-10)
    // -------------------------------------------------------------------------

    private function buildGrupoGA(array $aut, int $seq): void
    {
        $g = $this->el('autXML');
        $g->setAttribute('nAutXML', (string) $seq);
        $this->addDoc($g, $aut);
        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo H – Informações da Operação
    // -------------------------------------------------------------------------

    private function buildGrupoH(array $infOper): void
    {
        $g = $this->el('infOper');

        $this->add($g, 'pTransImovel',    $this->dec($infOper['pTransImovel'], 4));
        $this->add($g, 'vTotalOperacao',  $this->dec($infOper['vTotalOperacao'], 4));

        // H04 indTorna (somente nat 13 ou 14)
        if (isset($infOper['indTorna'])) {
            $this->add($g, 'indTorna', (string) $infOper['indTorna']);
        }

        // H05 gTorna (somente se indTorna=1)
        if (!empty($infOper['gTorna'])) {
            $gTorna = $this->el('gTorna');
            $this->add($gTorna, 'vTorna', $this->dec($infOper['gTorna']['vTorna'], 2));
            if (!empty($infOper['gTorna']['imovelTorna'])) {
                $imovelTorna = $this->el('imovelTorna');
                $this->buildImovelContent($imovelTorna, $infOper['gTorna']['imovelTorna']);
                $gTorna->appendChild($imovelTorna);
            }
            $g->appendChild($gTorna);
        }

        // H08 gRedAjusteImovel (condicional)
        if (!empty($infOper['gRedAjusteImovel'])) {
            $gRed = $this->el('gRedAjusteImovel');
            $red  = $infOper['gRedAjusteImovel'];
            $this->add($gRed, 'vInicial',        $this->dec($red['vInicial'], 2));
            if (isset($red['vITBI']))            $this->add($gRed, 'vITBI',            $this->dec($red['vITBI'], 2));
            if (isset($red['vLaudemio']))        $this->add($gRed, 'vLaudemio',        $this->dec($red['vLaudemio'], 2));
            if (isset($red['vOutorgaOnerosa']))  $this->add($gRed, 'vOutorgaOnerosa',  $this->dec($red['vOutorgaOnerosa'], 2));
            if (isset($red['vDemaisContrap']))   $this->add($gRed, 'vDemaisContrap',   $this->dec($red['vDemaisContrap'], 2));
            $this->add($gRed, 'vRedAjusteImovel', $this->dec($red['vRedAjusteImovel'], 2));
            $g->appendChild($gRed);
        }

        // H15 indRedSocial (condicional)
        if (isset($infOper['indRedSocial'])) {
            $this->add($g, 'indRedSocial', (string) $infOper['indRedSocial']);
        }

        // H16 instrumento (1-1)
        $inst = $this->el('instrumento');
        $this->add($inst, 'tpInstrumento', str_pad((string) $infOper['instrumento']['tpInstrumento'], 2, '0', STR_PAD_LEFT));
        if (!empty($infOper['instrumento']['xOutrosInst'])) {
            $this->add($inst, 'xOutrosInst', $infOper['instrumento']['xOutrosInst']);
        }
        $this->add($inst, 'dtInstrumento', $infOper['instrumento']['dtInstrumento']);
        $g->appendChild($inst);

        // H20 gIncorpLote (0-99)
        foreach ($infOper['gIncorpLote'] ?? [] as $incorp) {
            $gInc = $this->el('gIncorpLote');
            if (isset($incorp['indIncorpLote']))   $this->add($gInc, 'indIncorpLote',  (string) $incorp['indIncorpLote']);
            if (!empty($incorp['CNPJempImob']))    $this->add($gInc, 'CNPJempImob',    $this->cleanDoc($incorp['CNPJempImob']));
            $g->appendChild($gInc);
        }

        $this->add($g, 'indIntermedCorret', (string) $infOper['indIntermedCorret']);

        // H24 gIntermedCorret (0-99)
        foreach ($infOper['gIntermedCorret'] ?? [] as $i => $corret) {
            $gInt = $this->el('gIntermedCorret');
            $gInt->setAttribute('nCorretagem', (string) ($i + 1));
            $this->addDoc($gInt, $corret);
            $this->add($gInt, 'xNome',       $corret['xNome']);
            $this->add($gInt, 'vCorretagem', $this->dec($corret['vCorretagem'], 2));
            $g->appendChild($gInt);
        }

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo U – Informações da Tributação (IBS/CBS)
    // -------------------------------------------------------------------------

    private function buildGrupoU(array $gInfTrib): void
    {
        $g = $this->el('gInfTrib');

        // U02 gCompraGov (0-1)
        if (!empty($gInfTrib['gCompraGov'])) {
            $gGov = $this->el('gCompraGov');
            $gov  = $gInfTrib['gCompraGov'];
            $this->add($gGov, 'tpEnteGov',  (string) $gov['tpEnteGov']);
            $this->add($gGov, 'pRedutor',   $this->dec($gov['pRedutor'], 4));
            $this->add($gGov, 'tpOperGov',  (string) $gov['tpOperGov']);
            $g->appendChild($gGov);
        }

        // U06 IBSCBS (1-1)
        $gIBS = $this->el('IBSCBS');
        $ibs  = $gInfTrib['IBSCBS'];

        $this->add($gIBS, 'CST',       str_pad((string) $ibs['CST'], 3, '0', STR_PAD_LEFT));
        $this->add($gIBS, 'cClassTrib',str_pad((string) $ibs['cClassTrib'], 6, '0', STR_PAD_LEFT));

        // U09 gIBSCBS (condicional conforme CST)
        if (!empty($ibs['gIBSCBS'])) {
            $gVal = $this->el('gIBSCBS');
            $val  = $ibs['gIBSCBS'];

            $this->add($gVal, 'vOperacIndiv', $this->dec($val['vOperacIndiv'], 2));
            if (isset($val['vTornaIndiv']))     $this->add($gVal, 'vTornaIndiv',     $this->dec($val['vTornaIndiv'], 2));
            if (isset($val['vRedAjusteIndiv'])) $this->add($gVal, 'vRedAjusteIndiv', $this->dec($val['vRedAjusteIndiv'], 2));
            if (isset($val['vRedSocialIndiv'])) $this->add($gVal, 'vRedSocialIndiv', $this->dec($val['vRedSocialIndiv'], 2));
            $this->add($gVal, 'vBC', $this->dec($val['vBC'], 2));

            // U15 gIBSUF
            $gUF = $this->el('gIBSUF');
            $this->add($gUF, 'pIBSUF', $this->dec($val['gIBSUF']['pIBSUF'], 4));
            $gRedUF = $this->el('gRed');
            $this->add($gRedUF, 'pRedAliq', $this->dec($val['gIBSUF']['pRedAliq'], 4));
            $this->add($gRedUF, 'pAliqEfet', $this->dec($val['gIBSUF']['pAliqEfet'], 4));
            $gUF->appendChild($gRedUF);
            $this->add($gUF, 'vIBSUF', $this->dec($val['gIBSUF']['vIBSUF'], 2));
            $gVal->appendChild($gUF);

            // U21 gIBSMun
            $gMun = $this->el('gIBSMun');
            $this->add($gMun, 'pIBSMun', $this->dec($val['gIBSMun']['pIBSMun'], 4));
            $gRedMun = $this->el('gRed');
            $this->add($gRedMun, 'pRedAliq', $this->dec($val['gIBSMun']['pRedAliq'], 4));
            $this->add($gRedMun, 'pAliqEfet', $this->dec($val['gIBSMun']['pAliqEfet'], 4));
            $gMun->appendChild($gRedMun);
            $this->add($gMun, 'vIBSMun', $this->dec($val['gIBSMun']['vIBSMun'], 2));
            $gVal->appendChild($gMun);

            // U27 gCBS
            $gCBS = $this->el('gCBS');
            $this->add($gCBS, 'pCBS', $this->dec($val['gCBS']['pCBS'], 4));
            $gRedCBS = $this->el('gRed');
            $this->add($gRedCBS, 'pRedAliq', $this->dec($val['gCBS']['pRedAliq'], 4));
            $this->add($gRedCBS, 'pAliqEfet', $this->dec($val['gCBS']['pAliqEfet'], 4));
            $gCBS->appendChild($gRedCBS);
            $this->add($gCBS, 'vCBS', $this->dec($val['gCBS']['vCBS'], 2));
            $gVal->appendChild($gCBS);

            // U33 gTribCompraGov (condicional)
            if (!empty($val['gTribCompraGov'])) {
                $gTribGov = $this->el('gTribCompraGov');
                $tg = $val['gTribCompraGov'];
                $this->add($gTribGov, 'pAliqIBSUF',  $this->dec($tg['pAliqIBSUF'], 4));
                $this->add($gTribGov, 'vTribIBSUF',  $this->dec($tg['vTribIBSUF'], 2));
                $this->add($gTribGov, 'pAliqIBSMun', $this->dec($tg['pAliqIBSMun'], 4));
                $this->add($gTribGov, 'vTribIBSMun', $this->dec($tg['vTribIBSMun'], 2));
                $this->add($gTribGov, 'pAliqCBS',    $this->dec($tg['pAliqCBS'], 4));
                $this->add($gTribGov, 'vTribCBS',    $this->dec($tg['vTribCBS'], 2));
                $gVal->appendChild($gTribGov);
            }

            $gIBS->appendChild($gVal);
        }

        // U40 gEstornoCred (condicional conforme cClassTrib)
        if (!empty($ibs['gEstornoCred'])) {
            $gEst = $this->el('gEstornoCred');
            $this->add($gEst, 'vIBSEstCred', $this->dec($ibs['gEstornoCred']['vIBSEstCred'], 2));
            $this->add($gEst, 'vCBSEstCred', $this->dec($ibs['gEstornoCred']['vCBSEstCred'], 2));
            $gIBS->appendChild($gEst);
        }

        $g->appendChild($gIBS);
        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo W – Totais
    // -------------------------------------------------------------------------

    private function buildGrupoW(array $total): void
    {
        $g    = $this->el('total');
        $trib = $this->el('tribTot');

        $this->add($g, 'vTotalOperacao', $this->dec($total['vTotalOperacao'], 2));
        $this->add($g, 'vOperacIndiv',   $this->dec($total['vOperacIndiv'], 2));
        $this->add($trib, 'vRedAjusteIndiv', $this->dec($total['vRedAjusteIndiv'], 2));
        $this->add($trib, 'vRedSocialIndiv', $this->dec($total['vRedSocialIndiv'], 2));
        $this->add($trib, 'vBC',         $this->dec($total['vBC'], 2));
        $this->add($trib, 'vIBSUF',      $this->dec($total['vIBSUF'], 2));
        $this->add($trib, 'vIBSMun',     $this->dec($total['vIBSMun'], 2));
        $this->add($trib, 'vCBS',        $this->dec($total['vCBS'], 2));
        $g->appendChild($trib);
        $this->add($g, 'vNF', $this->dec($total['vNF'], 2));

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo Y – Pagamento
    // -------------------------------------------------------------------------

    private function buildGrupoY(array $pag): void
    {
        $g = $this->el('pag');

        foreach ($pag['detPag'] as $i => $det) {
            $gDet = $this->el('detPag');
            $gDet->setAttribute('nDetPag', (string) ($i + 1));

            $this->add($gDet, 'meioPag', str_pad((string) $det['meioPag'], 2, '0', STR_PAD_LEFT));
            if (!empty($det['xPag'])) {
                $this->add($gDet, 'xPag', $det['xPag']);
            }
            $this->add($gDet, 'vPag',          $this->dec($det['vPag'], 2));
            $this->add($gDet, 'periodParcelas', $det['periodParcelas']);
            if (isset($det['nParcelas']))        $this->add($gDet, 'nParcelas', (string) $det['nParcelas']);
            if (!empty($det['dtPag']))           $this->add($gDet, 'dtPag',     $det['dtPag']);
            if (!empty($det['dtVenc']))          $this->add($gDet, 'dtVenc',    $det['dtVenc']);

            $g->appendChild($gDet);
        }

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo Z – Informações Adicionais (0-1)
    // -------------------------------------------------------------------------

    private function buildGrupoZ(array $infAdic): void
    {
        $g = $this->el('infAdic');

        if (!empty($infAdic['infAdFisco'])) {
            $this->add($g, 'infAdFisco', $infAdic['infAdFisco']);
        }
        if (!empty($infAdic['infCpl'])) {
            $this->add($g, 'infCpl', $infAdic['infCpl']);
        }
        foreach ($infAdic['obsCont'] ?? [] as $obs) {
            $gObs = $this->el('obsCont');
            $gObs->setAttribute('xCampo', $obs['xCampo']);
            $this->add($gObs, 'xTexto', $obs['xTexto']);
            $g->appendChild($gObs);
        }
        foreach ($infAdic['obsFisco'] ?? [] as $obs) {
            $gObs = $this->el('obsFisco');
            $gObs->setAttribute('xCampo', $obs['xCampo']);
            $this->add($gObs, 'xTexto', $obs['xTexto']);
            $g->appendChild($gObs);
        }

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo ZD – Responsável Técnico (1-1)
    // -------------------------------------------------------------------------

    private function buildGrupoZD(array $resp): void
    {
        $g = $this->el('infRespTec');

        $this->add($g, 'CNPJ',     $this->cleanDoc($resp['CNPJ']));
        $this->add($g, 'xContato', $resp['xContato']);
        $this->add($g, 'email',    $resp['email']);
        $this->add($g, 'fone',     preg_replace('/\D/', '', $resp['fone']));

        $this->infNFeABI->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Grupo ZX – Informações Suplementares (QR Code – fora da assinatura)
    // -------------------------------------------------------------------------

    private function buildGrupoZX(DOMElement $root, array $supl): void
    {
        $g = $this->el('infNFeSupl');
        $this->add($g, 'qrCode',   $supl['qrCode']);
        $this->add($g, 'urlChave', $supl['urlChave']);
        $root->appendChild($g);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function buildEndereco(DOMElement $g, array $e): void
    {
        $this->add($g, 'xLgr',    $e['xLgr']);
        $this->add($g, 'nro',     $e['nro']);
        if (!empty($e['xCpl']))   $this->add($g, 'xCpl',    $e['xCpl']);
        if (!empty($e['xBairro'])) $this->add($g, 'xBairro', $e['xBairro']);
        $this->add($g, 'cMun',    (string) $e['cMun']);
        $this->add($g, 'xMun',    $e['xMun']);
        $this->add($g, 'UF',      $e['UF']);
        if (!empty($e['CEP']))     $this->add($g, 'CEP',     str_pad((string) $e['CEP'], 8, '0', STR_PAD_LEFT));
        if (!empty($e['cPais']))   $this->add($g, 'cPais',   (string) $e['cPais']);
        if (!empty($e['xPais']))   $this->add($g, 'xPais',   $e['xPais']);
        if (!empty($e['fone']))    $this->add($g, 'fone',    preg_replace('/\D/', '', $e['fone']));
    }

    /** Insere conteúdo de imóvel reutilizável (usado em imovelTorna). */
    private function buildImovelContent(DOMElement $g, array $imovel): void
    {
        $this->add($g, 'tipo', (string) $imovel['tipo']);
        $ender = $this->el('enderImovel');
        $this->buildEndereco($ender, $imovel['enderImovel']);
        $g->appendChild($ender);
        if (isset($imovel['areaTotal'])) {
            $this->add($g, 'areaTotal',  $this->dec($imovel['areaTotal'], 2));
            $this->add($g, 'uAreaTotal', $imovel['uAreaTotal']);
        }
    }

    /** Adiciona CNPJ ou CPF de forma exclusiva (CE). */
    private function addDoc(DOMElement $g, array $data): void
    {
        if (!empty($data['CNPJ'])) {
            $this->add($g, 'CNPJ', $this->cleanDoc($data['CNPJ']));
        } elseif (!empty($data['CPF'])) {
            $this->add($g, 'CPF', $this->cleanDoc($data['CPF']));
        }
    }

    private function cleanDoc(string $doc): string
    {
        return preg_replace('/\D/', '', $doc) ?? '';
    }

    private function el(string $name): DOMElement
    {
        return $this->dom->createElement($name);
    }

    private function add(DOMElement $parent, string $name, string $value): void
    {
        $node = $this->dom->createElement($name);
        $node->appendChild($this->dom->createTextNode($value));
        $parent->appendChild($node);
    }

    private function dec(float|int|string $value, int $decimals): string
    {
        return number_format((float) $value, $decimals, '.', '');
    }
}
