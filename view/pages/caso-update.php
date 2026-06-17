<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../repository/ClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';
require_once __DIR__ . '/../../entity/CasoReparacao.php';
require_once __DIR__ . '/../../entity/Cliente.php';

$db = DatabaseFactory::getTransaction();
$repo = new CasoReparacaoRepository($db);
$clienteRepo = new ClienteRepository($db);

// Obter ID do caso a editar
$id = $_GET['id'] ?? null;
if (!$id) {
    Redirect::to('./casos', 'form.id_not_provided', [], 'error');
}

// Buscar caso existente
$caso = $repo->getById($id);
if (!$caso) {
    Redirect::to('./casos', 'caso.not_found', [], 'error');
}

// Verificar permissões
if (!Gate::allows('update', $caso)) {
    Redirect::to('./casos', 'caso.update_not_authorized', [], 'error');
}

// Buscar clientes do utilizador
$clientes = $clienteRepo->getByUser($uid);
$clientesOptions = [];
foreach ($clientes as $cliente) {
    $clientesOptions[$cliente->getId()] = $cliente->getNome();
}

// Obter veículo atual
$veiculoAtual = $caso->getVeiculo();
$idVeiculoAtual = $caso->getIdVeiculo();
$idClienteAtual = $caso->getIdCliente();
$clientePlaceholderSelected = $idClienteAtual ? '' : ' selected';

// HTML customizado para pesquisa de veículos
$searchHTML = <<<HTML
    <div class="mb-3">
        <label class="form-label">Pesquisar Veículo Por <span class="text-danger">*</span></label>
        <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="search_type" id="search_cliente" value="cliente" checked>
            <label class="btn btn-outline-primary" for="search_cliente">Cliente</label>
            
            <input type="radio" class="btn-check" name="search_type" id="search_vin" value="vin">
            <label class="btn btn-outline-primary" for="search_vin">VIN</label>
            
            <input type="radio" class="btn-check" name="search_type" id="search_matricula" value="matricula">
            <label class="btn btn-outline-primary" for="search_matricula">Matrícula</label>
        </div>
    </div>

    <div class="mb-3" id="search-container-cliente">
        <label for="id_cliente_search" class="form-label">Pesquisar por Cliente <span class="text-danger">*</span></label>
        <select id="id_cliente_search" class="form-select">
            <option value="" disabled{$clientePlaceholderSelected} hidden>Selecione um cliente...</option>
HTML;

foreach ($clientesOptions as $clienteId => $nome) {
    $selected = ((int)$clienteId === (int)$idClienteAtual) ? ' selected' : '';
    $searchHTML .= "<option value=\"{$clienteId}\"{$selected}>{$nome}</option>";
}

$searchHTML .= <<<HTML
        </select>
    </div>

    <div class="mb-3" id="search-container-vin" style="display:none;">
        <label for="search_vin_input" class="form-label">VIN <span class="text-danger">*</span></label>
        <input type="text" id="search_vin_input" class="form-control" placeholder="Digite o VIN...">
    </div>

    <div class="mb-3" id="search-container-matricula" style="display:none;">
        <label for="search_matricula_input" class="form-label">Matrícula <span class="text-danger">*</span></label>
        <input type="text" id="search_matricula_input" class="form-control" placeholder="Digite a matrícula...">
    </div>
    
    <div class="mb-3" id="veiculo-container">
        <label for="id_veiculo" class="form-label">Veículo <span class="text-danger">*</span></label>
        <select name="id_veiculo" id="id_veiculo" class="form-select" required>
            <option value="{$idVeiculoAtual}" data-cliente-id="{$idClienteAtual}" selected>{$veiculoAtual->getDisplayName()}</option>
        </select>
    </div>

    <div class="mb-3" id="cliente-case-container" style="display:none;">
        <label for="id_cliente_case" class="form-label">Cliente do Caso <span class="text-danger">*</span></label>
        <select name="id_cliente" id="id_cliente_case" class="form-select" required>
            <option value="" disabled{$clientePlaceholderSelected} hidden>Selecione um cliente...</option>
HTML;

foreach ($clientesOptions as $clienteId => $nome) {
    $selected = ((int)$clienteId === (int)$idClienteAtual) ? ' selected' : '';
    $searchHTML .= "<option value=\"{$clienteId}\"{$selected}>{$nome}</option>";
}

$searchHTML .= <<<HTML
        </select>
    </div>
HTML;

// Usar FormRenderer com HTML customizado
$options = [
    'action' => './caso/update',
    'method' => 'POST',
    'context' => 'update',
    'prepend_html' => $searchHTML,
    'field_overrides' => [
        'id_veiculo' => ['show_in' => []], // Ocultar - já está no HTML customizado
        'id_cliente' => ['show_in' => []], // Ocultar - enviado por select customizado
        'veiculo' => ['show_in' => []], // Ocultar - é campo de visualização
    ],
    'buttons' => [
        ['label' => 'Atualizar', 'type' => 'submit', 'class' => 'btn btn-primary', 'id' => 'btn-submit'],
    ]
];

$content = RendererFactory::render('form', [$caso], '', $options);

$pageOptions = [
    'js' => './view/includes/caso-update.js',
];

echo PageRenderer::render('Editar Caso de Reparação', $content, $pageOptions);
