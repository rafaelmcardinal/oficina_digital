<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/VeiculoClienteRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';

$db =  DatabaseFactory::getTransaction();
$repo = new VeiculoClienteRepository($db);
$veiculos = $repo->getByUser($uid);
 

  $lista  =  RendererFactory::render('table',$veiculos, 'Lista Veículos');
$content = <<<HTML
 {$lista}
HTML;
$optionsPage = [
    'buttons' => [
        [
            'label' => 'Adicionar Veículo',
            'url'   => './veiculo-create',
            'class' => 'btn btn-small btn-outline-primary '
        ]
    ]
];
echo PageRenderer::render('Veículos', $content,$optionsPage);