<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/ClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';
$db =  DatabaseFactory::getTransaction();
$repo = new ClienteRepository($db);

// Redirect if id is missing
if (!isset($_GET['id']) ) {
   Redirect::to('./clientes','missing_params',[],'warning');
}
$id = $_GET['id'];

$oCliente = $repo->getById($id);
if ($oCliente == null) {
    Redirect::to('./clientes','not_found',[],'error');
}
if (!Gate::allows('delete', $oCliente)) {
    Redirect::to('./clientes','delete_not_authorized',[],'error');
}

$options = [
      'action' => './cliente/delete',
      'method' => 'POST',
      'context' => 'delete',
      'field_overrides' => [
          'id' => ['type' => 'hidden'],
          'nome' => ['type' => 'text','disabled' => 'true' ],
          'email' => ['type' => 'text', 'disabled' => 'true'],
          'telemovel' => ['type' => 'text', 'disabled' => 'true']
      ],
      'buttons' => [
          ['label' => 'Apagar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array($oCliente),"Apagar",$options);

$content = <<<HTML
{$form}
HTML;

echo PageRenderer::render('Eliminar Cliente', $content);

