<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../PageRenderer.php';
require_once __DIR__ . '/../RendererFactory.php';
require_once __DIR__ . '/../../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../../database/DatabaseFactory.php';
require_once __DIR__ . '/../Redirect.php';
require_once __DIR__ . '/../../policies/Gate.php';

$db = DatabaseFactory::getTransaction();
$repo = new CasoReparacaoRepository($db);

// Redirect if id is missing
if (!isset($_GET['id'])) {
   Redirect::to('./casos','missing_params',[],'warning');
}
$id = $_GET['id'];

$oCaso = $repo->getById($id);
if ($oCaso == null) {
    Redirect::to('./casos','not_found',[],'error');
}
if (!Gate::allows('delete', $oCaso)) {
    Redirect::to('./casos','caso.delete_not_authorized',[],'error');
}

$options = [
      'action' => './caso/delete',
      'method' => 'POST',
      'context' => 'delete',
      'field_overrides' => [
          'id' => ['type' => 'hidden'],
          'veiculo' => ['type' => 'text','disabled' => 'true'],
          'descricao' => ['type' => 'textarea', 'disabled' => 'true']
      ],
      'buttons' => [
          ['label' => 'Apagar', 'type' => 'submit', 'class' => 'btn btn-primary']
      ]
      ];
$form  =  RendererFactory::render('form',array($oCaso),"Apagar",$options);

$content = <<<HTML
{$form}
HTML;

echo PageRenderer::render('Eliminar Caso de Reparação', $content);
