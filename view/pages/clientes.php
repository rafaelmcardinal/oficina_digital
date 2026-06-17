<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/ClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';

$db =  DatabaseFactory::getTransaction();
$repo = new ClienteRepository($db);
$clientes = $repo->getByUser($uid);
$count = count($clientes);
 

  $lista  =  RendererFactory::render('table',$clientes, 'Lista Clientes');
$content = <<<HTML
 {$lista}
HTML;
$optionsPage = [
    'buttons' => [
        [
            'label' => 'Adicionar Cliente',
            'url'   => './cliente-create',
            'class' => 'btn btn-small btn-outline-primary '
        ]
    
    ]
];
echo PageRenderer::render('Clientes', $content,$optionsPage);