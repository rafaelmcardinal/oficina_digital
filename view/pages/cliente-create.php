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

if (!Gate::allows('store', new Cliente())) {
    Redirect::to('./clientes');
}

$options = [
      'action' => './cliente/store',
      'method' => 'POST',
      'context' => 'create',
      'buttons' => [
          ['label' => 'Criar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array(new Cliente()),"",$options);

$content = <<<HTML
{$form}
HTML;

echo PageRenderer::render('Criar Novo Cliente', $content);

