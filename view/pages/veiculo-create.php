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

if (!Gate::allows('store', new VeiculoCliente())) {
    Redirect::to('./veiculos','create_not_authrorized',[],'error');
}

$options = [
      'action' => './veiculo/store',
      'method' => 'POST',
      'context' => 'create',
      'buttons' => [
          ['label' => 'Criar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array(new VeiculoCliente($_GET)),"",$options);

$content = <<<HTML
{$form}
HTML;
$pageOpt = [
      'js' => './view/includes/veiculo-create.js',  
      ];
echo PageRenderer::render('Criar Veículo', $content,$pageOpt);

