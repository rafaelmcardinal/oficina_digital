<?php
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/VeiculoClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';


$uid =21;
$db =  DatabaseFactory::getTransaction();
$repo = new VeiculoClienteRepository($db);

// Redirect if id is missing
if (!isset($_GET['id']) ) {
   Redirect::to('./veiculos','missing_params',[],'warning');
}
$id = $_GET['id'];

$oVeiculoCliente = $repo->getById($id);
if ($oVeiculoCliente == null) {
    Redirect::to('./veiculos','not_found',[],'error');
}
if (!Gate::allows('delete', $oVeiculoCliente)) {
    Redirect::to('./veiculos','delete_not_authorized',[],'error');
}

$options = [
      'action' => './veiculo/delete',
      'method' => 'POST',
      'context' => 'delete',
      'field_overrides' => [
          'id' => ['type' => 'hidden'],
          'cliente-nome' => ['type' => 'text','disabled' => 'true' ],
          'veiculo-matricula' => ['type' => 'text', 'disabled' => 'true'],
          'veiculo-vin' => ['type' => 'text', 'disabled' => 'true'],
          'veiculo-ano' => ['type' => 'text', 'disabled' => 'true'],
          'veiculo-versao-modelo-marca-marca' => ['type' => 'text', 'disabled' => 'true'],
          'veiculo-versao-modelo-modelo' => ['type' => 'text', 'disabled' => 'true'],

      ],
      'buttons' => [
          ['label' => 'Apagar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array($oVeiculoCliente),"",$options);

$content = <<<HTML
{$form}
HTML;

echo PageRenderer::render('Apagar Veículo', $content);

