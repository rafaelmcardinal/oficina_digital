<?php

require_once __DIR__ . '/../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../repository/VeiculoRepository.php';
require_once __DIR__ . '/../repository/VeiculoClienteRepository.php';
require_once __DIR__ . '/../repository/ServicoRepository.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../view/Redirect.php';
require_once __DIR__ . '/../entity/CasoReparacao.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
require_once __DIR__ . '/../services/PdfGenerationService.php';

class CasoReparacaoController extends BaseController
{

    public static function delete()
    {
        $id = $_POST['id'] ?? null;

        $db = DatabaseFactory::getTransaction();
        
        $oRepo = new CasoReparacaoRepository($db);
        $oCaso = $oRepo->getById($id);

        self::authorize('delete', $oCaso, 'caso.delete_not_authorized');
        
        // Validar se pode deletar: não permitir se houver outsource em estado não terminal com caso iniciado
        if ($oCaso->getIdCasoDiagx()) {
            $oServicoRepo = new ServicoRepository($db);
            $aServicos = $oServicoRepo->getByCasoReparacao($id);
            
            foreach ($aServicos as $oServico) {
                if ($oServico->isOutsource() && !$oServico->isTerminal()) {
                    $diagxService = new DiagxteamIntegrationService();
                    if ($diagxService->hasCasoInitiated($oCaso->getIdCasoDiagx())) {
                        Redirect::to('./../casos', 'caso.cannot_cancel_with_pending_outsource', [], 'error');
                    }
                }
            }
            
            // Se existe caso diagxteam sem valores, fechar o caso diagxteam
            $diagxService = new DiagxteamIntegrationService();
            if (!$diagxService->hasCasoInitiated($oCaso->getIdCasoDiagx())) {
                $diagxService->closeCasoDiagxteam($oCaso->getIdCasoDiagx());
            }
        }

        if (!$oRepo->delete($id)) {
            Redirect::to('./../casos', 'caso.delete_error', [], 'error');
        }
        Redirect::to('./../casos', 'caso.deleted', ['descricao' => $oCaso->getDisplayName()], 'success');
    }

    public static function store(): void
    {
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        
        // ✔ Validate required fields
        if (empty($_POST['id_veiculo']) || empty($_POST['id_cliente']) || empty($_POST['descricao'])) {
            Redirect::back('form.empty_specify', ['campos' => 'cliente, veículo ou descrição'], 'error'); 
        }
        
        $data = $_POST;
        
        // ✔ Build CasoReparacao entity
        $oCaso = new CasoReparacao($data);

        // ✔ Save to database via repository
        $db = DatabaseFactory::getTransaction();
        $oRepo = new CasoReparacaoRepository($db);
        $veiculoClienteRepo = new VeiculoClienteRepository($db);
        self::authorize('store', $oCaso);
        
        $validation = $oCaso->validate($veiculoClienteRepo, $oRepo);
        if ($validation !== true) {
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }
        
        $oRepo->add($oCaso);
        
        // ✔ Redirect back to list
        Redirect::to('./../casos', 'caso.created', [], 'success');
    }

    public static function update(): void
    {
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        
        // ✔ Validate ID
        $id = $_POST['id'] ?? null;
        if (!$id) {
            Redirect::back('form.id_not_provided', [], 'error');
        }
        
        // ✔ Get existing caso
        $db = DatabaseFactory::getTransaction();
        $oRepo = new CasoReparacaoRepository($db);
        $veiculoClienteRepo = new VeiculoClienteRepository($db);
        $oCasoExisting = $oRepo->getById($id);
        
        if (!$oCasoExisting) {
            Redirect::to('./../casos', 'caso.not_found', [], 'error');
        }
        
        // ✔ Verify authorization before update
        self::authorize('update', $oCasoExisting, 'caso.update_not_authorized');
        
        // ✔ Validate required fields
        if (empty($_POST['id_veiculo']) || empty($_POST['id_cliente']) || empty($_POST['descricao'])) {
            Redirect::back('form.empty_specify', ['campos' => 'cliente, veículo ou descrição'], 'error'); 
        }
        
        $data = $_POST;
        
        // ✔ Build updated CasoReparacao entity
        $oCaso = new CasoReparacao($data);
        
        $validation = $oCaso->validate($veiculoClienteRepo, $oRepo);
        if ($validation !== true) {
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }
        
        if (!$oRepo->edit($oCaso)) {
            Redirect::back('caso.update_error', [], 'error');
        }
        
        // ✔ Redirect back to list
        Redirect::to('./../casos', 'caso.updated', [], 'success');
    }

    public static function downloadPdf(): void
    {
        // ✔ Ensure user is authenticated
        self::requireAuth();

        // ✔ Validate ID
        $id = $_GET['id'] ?? null;
        if (!$id) {
            Redirect::back('form.id_not_provided', [], 'error');
        }

        // ✔ Get caso
        $db = DatabaseFactory::getTransaction();
        $oRepo = new CasoReparacaoRepository($db);
        $oCaso = $oRepo->getById($id);

        if (!$oCaso) {
            Redirect::to('./../casos', 'caso.not_found', [], 'error');
        }

        // ✔ Verify authorization via policy
        self::authorize('downloadPdf', $oCaso, 'caso.pdf_not_authorized');

        // ✔ Generate and download PDF
        try {
            $pdfService = new PdfGenerationService();
            $pdfService->downloadCasoPdf($oCaso);
        } catch (Exception $e) {
            Redirect::back('erro.pdf_generation', ['erro' => $e->getMessage()], 'error');
        }
    }
}
