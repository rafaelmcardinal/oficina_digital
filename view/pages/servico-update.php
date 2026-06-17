<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/ServicoRepository.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../repository/TipoServicoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';
require_once __DIR__ . '/../../services/DiagxteamIntegrationService.php';

$db = DatabaseFactory::getTransaction();
$repo = new ServicoRepository($db);
$casoRepo = new CasoReparacaoRepository($db);
$tipoServicoRepo = new TipoServicoRepository($db);

// Redirect if id is missing
if (!isset($_GET['id'])) {
    Redirect::back('missing_params', [], 'warning');
}
$id = $_GET['id'];

$oServico = $repo->getById($id);
if ($oServico == null) {
    Redirect::back('servico.not_found', [], 'error');
}

// Buscar o caso de reparação
$oCaso = $casoRepo->getById($oServico->getIdCasoReparacao());
if (!$oCaso) {
    Redirect::back('caso.not_found', [], 'error');
}

// Verificar autorização
if (!Gate::allows('update', $oServico, $oCaso)) {
    Redirect::to('./../caso-detalhes?id=' . $oCaso->getId(), 'servico.update_not_authorized', [], 'error');
}

$outsourcePricing = null;
if ($oServico->isOutsource() && $oCaso->getIdCasoDiagx() && $oServico->getIdTicketDiagx()) {
    $integrationService = new DiagxteamIntegrationService($db);
    $outsourcePricing = $integrationService->calculateOutsourceServicoPrice($oServico, $oCaso);
}

// Buscar todos os tipos de serviço para mapear labels do dropdown e JavaScript
$tiposServico = $tipoServicoRepo->getAll();
$tiposServicoOptions = [];
$tiposServicoJson = [];
foreach ($tiposServico as $tipo) {
    $descricaoTipo = trim((string)($tipo->getDescricao() ?? ''));
    $labelTipo = $descricaoTipo !== '' ? $descricaoTipo : (string)$tipo->getNome();

    $tiposServicoOptions[$tipo->getId()] = $labelTipo;
    $tiposServicoJson[$tipo->getId()] = [
        'nome' => $tipo->getNome(),
        'descricao' => $descricaoTipo,
        'assistencia_dxt' => $tipo->getAssistenciaDxt() ? true : false,
        'outsource' => $tipo->isOutsource() ? true : false
    ];
}
$tiposServicoJsonStr = json_encode($tiposServicoJson);
$outsourcePricingJson = json_encode($outsourcePricing);

$tipoExecucaoAtual = $oServico->isOutsource() ? 'externo' : 'interno';
$checkedInterno = $tipoExecucaoAtual === 'interno' ? ' checked' : '';
$checkedExterno = $tipoExecucaoAtual === 'externo' ? ' checked' : '';
$tipoExecucaoHtml = <<<HTML
<div class="mb-3">
    <label class="form-label d-block">Classificação do Serviço</label>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="tipo_execucao" id="tipo_execucao_interno" value="interno"{$checkedInterno}>
        <label class="form-check-label" for="tipo_execucao_interno">Interno</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="tipo_execucao" id="tipo_execucao_externo" value="externo"{$checkedExterno}>
        <label class="form-check-label" for="tipo_execucao_externo">Externo</label>
    </div>
</div>
HTML;

$options = [
    'action' => './servico/update',
    'method' => 'POST',
    'context' => 'update',
    'prepend_html' => $tipoExecucaoHtml,
    'field_overrides' => [
        'id' => ['type' => 'hidden'],
        'id_caso_reparacao' => ['type' => 'hidden'],
        'id_tipo' => ['type' => 'select', 'options' => $tiposServicoOptions]
    ],
    'buttons' => [
        ['label' => 'Atualizar', 'type' => 'submit', 'class' => 'btn btn-primary']
    ]
];

$form = RendererFactory::render('form', array($oServico), "Editar Serviço", $options);

$infoCaso = <<<HTML
<div class="alert alert-info">
    <strong>Caso de Reparação:</strong> {$oCaso->getDescricao()}<br>
    <strong>Veículo:</strong> {$oCaso->getVeiculo()->getDisplayName()}
</div>
HTML;

$alertaDxt = <<<HTML
<div id="alerta-assistencia-dxt" class="alert alert-warning" style="display: none;">
    <i class="mdi mdi-alert"></i>
    <strong>Atenção:</strong> Este serviço será reencaminhado para a DiagXTeam e terá custos associados.
</div>
HTML;

$javascript = <<<HTML
<script>
const tiposServico = {$tiposServicoJsonStr};
const outsourcePricing = {$outsourcePricingJson};

document.addEventListener('DOMContentLoaded', function() {
    const selectTipo = document.querySelector('select[name="id_tipo"]');
    const radioTipoExecucao = document.querySelectorAll('input[name="tipo_execucao"]');
    const alertaDxt = document.getElementById('alerta-assistencia-dxt');
    const inputPreco = document.querySelector('input[name="preco"]');
    const inputDesconto = document.querySelector('input[name="desconto"]');
    const inputPrecoFinal = document.querySelector('input[name="preco_final"]');

    function getTipoExecucaoSelecionado() {
        const selected = document.querySelector('input[name="tipo_execucao"]:checked');
        return selected ? selected.value : 'interno';
    }

    function tipoCompativelComExecucao(tipo, execucao) {
        if (execucao === 'externo') {
            return !!tipo.outsource;
        }
        return !tipo.outsource;
    }

    function atualizarTiposPorExecucao() {
        if (!selectTipo || !radioTipoExecucao.length) return;

        const valorAnterior = selectTipo.value;
        const execucao = getTipoExecucaoSelecionado();

        selectTipo.innerHTML = '<option value="">Selecione...</option>';

        Object.entries(tiposServico).forEach(([id, tipo]) => {
            if (!tipoCompativelComExecucao(tipo, execucao)) {
                return;
            }

            const option = document.createElement('option');
            option.value = id;
            option.textContent = (tipo.descricao && tipo.descricao.trim() !== '') ? tipo.descricao : tipo.nome;
            if (id === valorAnterior) {
                option.selected = true;
            }
            selectTipo.appendChild(option);
        });
    }
    
    // Função para calcular e atualizar o preço final
    function updatePrecoFinal() {
        if (!inputPrecoFinal) return;

        const idTipo = selectTipo?.value;
        const isOutsource = !!(idTipo && tiposServico[idTipo] && tiposServico[idTipo].outsource);
        if (isOutsource && outsourcePricing !== null) {
            const inputMargem = document.querySelector('input[name="margem"]');
            const margem = parseFloat(inputMargem?.value || 0);
            const precoComDesconto = Number(outsourcePricing.preco_com_desconto || 0);
            inputPrecoFinal.value = (precoComDesconto * (1 + margem / 100)).toFixed(2);
            return;
        }
        
        const preco = parseFloat(inputPreco?.value || 0);
        const desconto = parseFloat(inputDesconto?.value || 0);
        const precoFinal = preco * (1 - desconto / 100);
        
        inputPrecoFinal.value = precoFinal.toFixed(2);
    }

    function applyOutsourcePricingLock() {
        const idTipo = selectTipo?.value;
        const isOutsource = !!(idTipo && tiposServico[idTipo] && tiposServico[idTipo].outsource);

        const inputMargem = document.querySelector('input[name="margem"]');
        const wrapperMargem = inputMargem ? inputMargem.closest('.mb-3') : null;

        if (isOutsource) {
            if (inputPreco) {
                inputPreco.value = Number(outsourcePricing?.preco || 0).toFixed(2);
                inputPreco.setAttribute('disabled', 'disabled');
            }
            if (inputDesconto) {
                inputDesconto.value = Number(outsourcePricing?.desconto || 0).toFixed(2);
                inputDesconto.setAttribute('disabled', 'disabled');
            }
            if (wrapperMargem) wrapperMargem.style.display = '';
        } else {
            if (inputPreco) {
                inputPreco.removeAttribute('disabled');
            }
            if (inputDesconto) {
                inputDesconto.removeAttribute('disabled');
            }
            if (inputMargem) inputMargem.value = '0';
            if (wrapperMargem) wrapperMargem.style.display = 'none';
        }

        updatePrecoFinal();
    }
    
    if (selectTipo && alertaDxt) {
        selectTipo.addEventListener('change', function() {
            const idTipo = this.value;
            
            if (idTipo && tiposServico[idTipo] && tiposServico[idTipo].assistencia_dxt) {
                alertaDxt.style.display = 'block';
            } else {
                alertaDxt.style.display = 'none';
            }

            applyOutsourcePricingLock();
        });

        if (radioTipoExecucao.length) {
            radioTipoExecucao.forEach((radio) => radio.addEventListener('change', function() {
                atualizarTiposPorExecucao();
                selectTipo.dispatchEvent(new Event('change'));
            }));
        }

        atualizarTiposPorExecucao();
        selectTipo.dispatchEvent(new Event('change'));
    }
    
    // Adicionar eventos para atualizar o preço final
    if (inputPreco) {
        inputPreco.addEventListener('change', updatePrecoFinal);
        inputPreco.addEventListener('input', updatePrecoFinal);
    }
    
    if (inputDesconto) {
        inputDesconto.addEventListener('change', updatePrecoFinal);
        inputDesconto.addEventListener('input', updatePrecoFinal);
    }

    const inputMargemEl = document.querySelector('input[name="margem"]');
    if (inputMargemEl) {
        inputMargemEl.addEventListener('change', updatePrecoFinal);
        inputMargemEl.addEventListener('input', updatePrecoFinal);
    }
    
    // Calcular preço final inicialmente
    updatePrecoFinal();
});
</script>
HTML;

$content = <<<HTML
{$infoCaso}
{$alertaDxt}
{$form}
{$javascript}
HTML;

echo PageRenderer::render('Editar Serviço', $content);
