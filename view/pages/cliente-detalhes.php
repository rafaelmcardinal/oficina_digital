<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../ButtonHelper.php';
require_once __DIR__ . '/../../controllers/ClienteController.php';

// Obter dados do cliente
$data = ClienteController::detalhes();
$oCliente = $data['cliente'];
$veiculos = $oCliente->getVeiculos();
$casos = $oCliente->getCasos();

// Informações do cliente
$infoCliente = RendererFactory::render('card', [$oCliente], 'Informações do Cliente', [
    'buttons' => [],
    'headerColor' => 'primary'
]);

// Lista de veículos
$countVeiculos = count($veiculos);
$listaVeiculos = '';
if ($countVeiculos > 0) {
    $listaVeiculos = RendererFactory::render('table', $veiculos, 'Veículos do Cliente (' . $countVeiculos . ')');
} else {
    $listaVeiculos = <<<HTML
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">Veículos do Cliente</h5>
        </div>
        <div class="card-body">
            <p>Este cliente ainda não tem veículos registados.</p>
        </div>
    </div>
HTML;
}

// Lista de casos de reparação
$countCasos = count($casos);
$listaCasos = '';
if ($countCasos > 0) {
    $listaCasos = RendererFactory::render('table', $casos, 'Casos de Reparação (' . $countCasos . ')');
} else {
    $listaCasos = <<<HTML
    <div class="card mb-4">
        <div class="card-header bg-warning text-white">
            <h5 class="mb-0">Casos de Reparação</h5>
        </div>
        <div class="card-body">
            <p>Este cliente ainda não tem casos de reparação registados.</p>
        </div>
    </div>
HTML;
}

$content = <<<HTML
{$infoCliente}
{$listaVeiculos}
{$listaCasos}
HTML;

$optionsPage = [
    'buttons' => [
        ButtonHelper::back(),
        [
            'label' => 'Editar Cliente',
            'url'   => './cliente-update?id=' . $oCliente->getId(),
            'class' => 'btn btn-small btn-outline-primary'
        ],
        [
            'label' => 'Adicionar Veículo',
            'url'   => './veiculo-create?id_cliente=' . $oCliente->getId(),
            'class' => 'btn btn-small btn-outline-success'
        ]
    ]
];

echo PageRenderer::render('Detalhes do Cliente', $content, $optionsPage);
