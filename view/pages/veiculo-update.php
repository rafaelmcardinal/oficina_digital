<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/VeiculoClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';

$db =  DatabaseFactory::getTransaction();
$repo = new VeiculoClienteRepository($db);

// Redirect if id is missing
if (!isset($_GET['id']) ) {
   Redirect::to('./veiculos','missing_params',[],'warning');
}
$id = $_GET['id'];

$oVeiculo = $repo->getById($id);
if ($oVeiculo == null) {
    Redirect::to('./veiculos','not_found',[],'error');
}
if (!Gate::allows('update', $oVeiculo)) {
    Redirect::to('./veiculos','veiculo.update_not_authorized',[],'error');
}

$options = [
      'action' => './veiculo/update',
      'method' => 'POST',
      'context' => 'update',
      'field_overrides' => [
          'id' => ['type' => 'hidden']
      ],
      'buttons' => [
          ['label' => 'Editar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array($oVeiculo),"",$options);

$content = <<<HTML
{$form}
HTML;
$pageOpt = [
      'js' => './view/includes/veiculo-create.js',  
      ];
echo PageRenderer::render('Editar Veículo', $content,$pageOpt);
