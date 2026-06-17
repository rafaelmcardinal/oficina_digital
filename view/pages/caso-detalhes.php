<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../ButtonHelper.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../repository/ServicoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';

$db = DatabaseFactory::getTransaction();
$casoRepo = new CasoReparacaoRepository($db);
$servicoRepo = new ServicoRepository($db);

// Redirect if id is missing
if (!isset($_GET['id'])) {
    Redirect::to('./casos', 'missing_params', [], 'warning');
}
$id = $_GET['id'];

$oCaso = $casoRepo->getById($id);
if ($oCaso == null) {
    Redirect::to('./casos', 'caso.not_found', [], 'error');
}

// Verificar autorização para ver o caso
if (!Gate::allows('update', $oCaso)) {
    Redirect::to('./casos', 'caso.view_not_authorized', [], 'error');
}

// Buscar serviços do caso
$servicos = $servicoRepo->getByCasoReparacao($id);
$servicosInternos = array_values(array_filter($servicos, fn($servico) => !$servico->isOutsource()));
$servicosExternos = array_values(array_filter($servicos, fn($servico) => $servico->isOutsource()));

// Informações do caso usando CardRenderer
$infoCaso = RendererFactory::render('card', [$oCaso], 'Informações do Caso de Reparação', [
    'headerColor' => 'primary',
    'containerClass' => 'mb-4',
    'buttons' => function($caso) {
        // Filtrar botões de detalhes e PDF, e adicionar transições
        $buttons = array_filter($caso::getButtons(), fn($btn) => !str_contains($btn['class'], 'mdi-eye') );
        $transitionButtons = $caso->getTransitionButtons();
        return array_merge($buttons, $transitionButtons);
    }
]);

// Listas de serviços separadas por classificação
$listaServicosInternos = !empty($servicosInternos)
    ? RendererFactory::render('table', $servicosInternos, 'Serviços Internos', [
        'buttons' => fn($servico) => $servico->getInstanceButtons(),
        'exclude' => ['margem'],
    ])
    : "<div class='alert alert-light border'>Sem serviços internos.</div>";

$listaServicosExternos = !empty($servicosExternos)
    ? RendererFactory::render('table', $servicosExternos, 'Serviços Externos', [
        'buttons' => fn($servico) => $servico->getInstanceButtons()
    ])
    : "<div class='alert alert-light border'>Sem serviços externos.</div>";

$content = <<<HTML
{$infoCaso}
{$listaServicosInternos}
{$listaServicosExternos}
HTML;

$optionsPage = [
    'buttons' => [
        ButtonHelper::back(),
        [
            'label' => 'Adicionar Serviço',
            'url'   => './servico-create?id_caso=' . $id,
            'class' => 'btn btn-small btn-outline-success'
        ]
    ]
];

echo PageRenderer::render('Detalhes do Caso de Reparação', $content, $optionsPage);
