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

if (!Gate::allows('store', new CasoReparacao())) {
    Redirect::to('./casos');
}

// Buscar clientes do utilizador
$clientes = $clienteRepo->getByUser($uid);
$clientesOptions = [];
foreach ($clientes as $cliente) {
    $clientesOptions[$cliente->getId()] = $cliente->getNome();
}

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
            <option value="" disabled selected hidden>Selecione um cliente...</option>
HTML;

foreach ($clientesOptions as $clienteId => $nome) {
    $searchHTML .= "<option value=\"{$clienteId}\">{$nome}</option>";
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
    
    <div class="mb-3" id="veiculo-container" style="display:none;">
        <label for="id_veiculo" class="form-label">Veículo <span class="text-danger">*</span></label>
        <select name="id_veiculo" id="id_veiculo" class="form-select" required disabled>
            <option value="" disabled selected hidden>Selecione um veículo...</option>
        </select>
    </div>

    <div class="mb-3" id="cliente-case-container" style="display:none;">
        <label for="id_cliente_case" class="form-label">Cliente do Caso <span class="text-danger">*</span></label>
        <select name="id_cliente" id="id_cliente_case" class="form-select" required>
            <option value="" disabled selected hidden>Selecione um cliente...</option>
HTML;

foreach ($clientesOptions as $clienteId => $nome) {
    $searchHTML .= "<option value=\"{$clienteId}\">{$nome}</option>";
}

$searchHTML .= <<<HTML
        </select>
    </div>
HTML;

// Usar FormRenderer com HTML customizado
$caso = new CasoReparacao();
$options = [
    'action' => './caso/store',
    'method' => 'POST',
    'context' => 'create',
    'prepend_html' => $searchHTML,
    'field_overrides' => [
        'id_veiculo' => ['show_in' => []], // Ocultar - já está no HTML customizado
        'id_cliente' => ['show_in' => []], // Ocultar - enviado por select customizado
        'veiculo' => ['show_in' => []], // Ocultar - é campo de visualização
    ],
    'buttons' => [
        ['label' => 'Continuar', 'type' => 'submit', 'class' => 'btn btn-primary', 'id' => 'btn-submit', 'disabled' => true]
    ]
];

$content = RendererFactory::render('form', [$caso], '', $options);

$pageOptions = [
    'js' => './view/includes/caso-create.js',
];

echo PageRenderer::render('Criar Novo Caso de Reparação', $content, $pageOptions);
