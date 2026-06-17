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
require_once __DIR__ . '/../../entity/Servico.php';

$db = DatabaseFactory::getTransaction();
$repo = new ServicoRepository($db);
$casoRepo = new CasoReparacaoRepository($db);
$tipoServicoRepo = new TipoServicoRepository($db);

// Validar se o id_caso foi fornecido
if (!isset($_GET['id_caso'])) {
    Redirect::to('./casos', 'missing_params', [], 'warning');
}

$idCaso = $_GET['id_caso'];

// Buscar o caso de reparação
$oCaso = $casoRepo->getById($idCaso);
if (!$oCaso) {
    Redirect::to('./casos', 'caso.not_found', [], 'error');
}

// Verificar autorização para adicionar serviço ao caso
$oServico = new Servico(['id_caso_reparacao' => $idCaso]);
if (!Gate::allows('store', $oServico, $oCaso)) {
    Redirect::to('./caso-detalhes?id=' . $idCaso, 'servico.store_not_authorized', [], 'error');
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

$tipoExecucaoHtml = <<<HTML
<div class="mb-3">
    <label class="form-label d-block">Classificação do Serviço</label>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="tipo_execucao" id="tipo_execucao_interno" value="interno" checked>
        <label class="form-check-label" for="tipo_execucao_interno">Interno</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="tipo_execucao" id="tipo_execucao_externo" value="externo">
        <label class="form-check-label" for="tipo_execucao_externo">Externo</label>
    </div>
</div>
HTML;

$options = [
    'action' => './servico/store',
    'method' => 'POST',
    'context' => 'create',
    'prepend_html' => $tipoExecucaoHtml,
    'field_overrides' => [
        'id_caso_reparacao' => ['type' => 'hidden', 'value' => $idCaso],
        'id_tipo' => ['type' => 'select', 'options' => $tiposServicoOptions]
    ],
    'buttons' => [
        ['label' => 'Criar', 'type' => 'submit', 'class' => 'btn btn-primary']
    ]
];

$form = RendererFactory::render('form', array($oServico), "Adicionar Serviço", $options);

$infoCaso = <<<HTML
<div class="alert alert-info">
    <strong>Caso de Reparação:</strong> {$oCaso->getDisplayName()}<br>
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
                inputPreco.value = '0.00';
                inputPreco.setAttribute('disabled', 'disabled');
            }
            if (inputDesconto) {
                inputDesconto.value = '0.00';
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

echo PageRenderer::render('Adicionar Serviço', $content);
