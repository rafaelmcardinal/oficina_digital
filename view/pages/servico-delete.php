<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/ServicoRepository.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';

$db = DatabaseFactory::getTransaction();
$repo = new ServicoRepository($db);
$casoRepo = new CasoReparacaoRepository($db);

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
if (!Gate::allows('delete', $oServico, $oCaso)) {
    Redirect::to('./../caso-detalhes?id=' . $oCaso->getId(), 'servico.delete_not_authorized', [], 'error');
}

$options = [
    'action' => './servico/delete',
    'method' => 'POST',
    'context' => 'delete',
    'field_overrides' => [
        'id' => ['type' => 'hidden'],
        'descricao' => ['type' => 'textarea', 'disabled' => 'true'],
        'tipo' => ['label' => 'Tipo de Serviço', 'type' => 'text', 'disabled' => 'true'],
                'preco' => ['disabled' => 'true'],
        'desconto' => ['disabled' => 'true'],
        'preco_final' => ['disabled' => 'true'],

        'estado' => ['disabled' => 'true']
    ],
    'buttons' => [
        ['label' => 'Apagar', 'type' => 'submit', 'class' => 'btn btn-danger']
    ]
];

$form = RendererFactory::render('form', array($oServico), "Apagar Serviço", $options);

$infoCaso = <<<HTML
<div class="alert alert-info">
    <strong>Caso de Reparação:</strong> {$oCaso->getDisplayName()}<br>
    <strong>Veículo:</strong> {$oCaso->getVeiculo()->getDisplayName()}
</div>
HTML;

$content = <<<HTML
{$infoCaso}
{$form}
HTML;

echo PageRenderer::render('Eliminar Serviço', $content);
