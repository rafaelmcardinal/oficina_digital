<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';

$db = DatabaseFactory::getTransaction();
$repo = new CasoReparacaoRepository($db);

$casosAbertos = $repo->getAbertosByUser($uid);
$casosSuspensos = $repo->getSuspensosByUser($uid);

$hojeInicio = new DateTime('today');
$hojeFim = (clone $hojeInicio)->modify('+1 day');

$semanaInicio = new DateTime('monday this week');
$semanaFim = (clone $semanaInicio)->modify('+1 week');

$mesInicio = new DateTime('first day of this month 00:00:00');
$mesFim = (clone $mesInicio)->modify('+1 month');

$resumoDia = $repo->getFechadosResumoByUserAndPeriod(
    (int)$uid,
    $hojeInicio->format('Y-m-d H:i:s'),
    $hojeFim->format('Y-m-d H:i:s')
);

$resumoSemana = $repo->getFechadosResumoByUserAndPeriod(
    (int)$uid,
    $semanaInicio->format('Y-m-d H:i:s'),
    $semanaFim->format('Y-m-d H:i:s')
);

$resumoMes = $repo->getFechadosResumoByUserAndPeriod(
    (int)$uid,
    $mesInicio->format('Y-m-d H:i:s'),
    $mesFim->format('Y-m-d H:i:s')
);

$countAbertos = count($casosAbertos);
$countSuspensos = count($casosSuspensos);

$labelAbertos = $countAbertos === 1 ? 'caso aberto' : 'casos abertos';
$labelSuspensos = $countSuspensos === 1 ? 'caso suspenso' : 'casos suspensos';

$diaCasosLabel = $resumoDia['total_casos'] === 1 ? 'caso fechado' : 'casos fechados';
$semanaCasosLabel = $resumoSemana['total_casos'] === 1 ? 'caso fechado' : 'casos fechados';
$mesCasosLabel = $resumoMes['total_casos'] === 1 ? 'caso fechado' : 'casos fechados';

$diaValor = number_format((float)$resumoDia['total_valor'], 2, ',', '.');
$semanaValor = number_format((float)$resumoSemana['total_valor'], 2, ',', '.');
$mesValor = number_format((float)$resumoMes['total_valor'], 2, ',', '.');

$cardsAbertos = RendererFactory::render('card', $casosAbertos, null, [
    'headerColor' => 'info',
    'containerClass' => 'dashboard-card',
    'maxWidth' => null,
    'buttons' => fn($caso) => $caso->getInstanceButtons(),
]);

$cardsSuspensos = RendererFactory::render('card', $casosSuspensos, null, [
    'headerColor' => 'warning',
    'containerClass' => 'dashboard-card',
    'maxWidth' => null,
    'buttons' => fn($caso) => $caso->getInstanceButtons(),
]);

$content = <<<HTML
<style>
    .dashboard-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }

    .dashboard-kpi-card {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #fff;
        padding: 12px 14px;
    }

    .dashboard-kpi-title {
        font-size: 0.95rem;
        font-weight: 600;
        margin-bottom: 6px;
        color: #1f2937;
    }

    .dashboard-kpi-main {
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 2px;
        color: #0f172a;
    }

    .dashboard-kpi-sub {
        font-size: 0.9rem;
        color: #475569;
    }

    .dashboard-kpi-total {
        display: inline-block;
        margin-top: 6px;
        padding: 4px 8px;
        border-radius: 999px;
        background: #e8f1ff;
        color: #0b57d0;
        font-size: 0.98rem;
        font-weight: 700;
        border: 1px solid #c9dcff;
    }

    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(420px, 520px));
        justify-content: start;
        gap: 12px;
    }

    .dashboard-cards .dashboard-card {
        width: 100%;
        max-width: 520px;
        margin: 0;
    }

    @media (max-width: 640px) {
        .dashboard-cards {
            grid-template-columns: 1fr;
        }

        .dashboard-cards .dashboard-card {
            max-width: 100%;
        }
    }

    .dashboard-cards .dashboard-card .card-body .col-md-6,
    .dashboard-cards .dashboard-card .card-body .col-md-12 {
        flex: 0 0 100%;
        max-width: 100%;
    }

    .dashboard-cards .dashboard-card .card-body p {
        text-align: left;
        margin-bottom: 0.25rem;
    }

    .dashboard-cards .dashboard-card .card-footer {
        padding-top: 0.75rem;
        margin-top: 0.75rem;
    }
</style>

<div class="dashboard-kpis">
    <div class="dashboard-kpi-card">
        <div class="dashboard-kpi-title">Total do dia</div>
        <div class="dashboard-kpi-main">{$resumoDia['total_casos']} {$diaCasosLabel}</div>
        <div class="dashboard-kpi-sub">Valor total</div>
        <div class="dashboard-kpi-total">{$diaValor}€</div>
    </div>

    <div class="dashboard-kpi-card">
        <div class="dashboard-kpi-title">Esta semana</div>
        <div class="dashboard-kpi-main">{$resumoSemana['total_casos']} {$semanaCasosLabel}</div>
        <div class="dashboard-kpi-sub">Valor total</div>
        <div class="dashboard-kpi-total">{$semanaValor}€</div>
    </div>

    <div class="dashboard-kpi-card">
        <div class="dashboard-kpi-title">Este mês</div>
        <div class="dashboard-kpi-main">{$resumoMes['total_casos']} {$mesCasosLabel}</div>
        <div class="dashboard-kpi-sub">Valor total</div>
        <div class="dashboard-kpi-total">{$mesValor}€</div>
    </div>
</div>

<div class="mb-4">
    <h4>{$countAbertos} {$labelAbertos}</h4>
    <div class="dashboard-cards">
        {$cardsAbertos}
    </div>
</div>

<div class="mb-4">
    <h4>{$countSuspensos} {$labelSuspensos}</h4>
    <div class="dashboard-cards">
        {$cardsSuspensos}
    </div>
</div>
HTML;

echo PageRenderer::render('Dashboard', $content);