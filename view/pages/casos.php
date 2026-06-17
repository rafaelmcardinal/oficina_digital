<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';

$db = DatabaseFactory::getTransaction();
$repo = new CasoReparacaoRepository($db);
$casos = $repo->getByUser($uid);
$count = count($casos);

$lista = RendererFactory::render('table', $casos, 'Lista Casos de Reparação', [
    'buttons' => fn($caso) => $caso->getInstanceButtons()
]);
$content = <<<HTML
 {$lista}
HTML;

$optionsPage = [
    'buttons' => [
        [
            'label' => 'Adicionar Caso de Reparação',
            'url'   => './caso-create',
            'class' => 'btn btn-small btn-outline-primary '
        ]
    
    ]
];

echo PageRenderer::render('Casos de Reparação', $content, $optionsPage);
