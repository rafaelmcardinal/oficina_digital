<?php

require_once __DIR__ . '/../repository/ServicoRepository.php';
require_once __DIR__ . '/../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../repository/TipoServicoRepository.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../view/Redirect.php';
require_once __DIR__ . '/../entity/Servico.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';

class ServicoController extends BaseController
{
    private static function validateTipoExecucaoCompatibility(array $data, TipoServicoRepository $tipoRepo): void
    {
        $tipoExecucao = $data['tipo_execucao'] ?? null;
        if (!in_array($tipoExecucao, ['interno', 'externo'], true)) {
            Redirect::back('form.empty_specify', ['campos' => 'classificação do serviço'], 'error');
        }

        $idTipo = isset($data['id_tipo']) ? (int)$data['id_tipo'] : 0;
        $tipo = $tipoRepo->getById($idTipo);
        if (!$tipo) {
            Redirect::back('form.empty_specify', ['campos' => 'tipo de serviço válido'], 'error');
        }

        $isExterno = $tipo->isOutsource();
        $esperadoExterno = $tipoExecucao === 'externo';
        if ($isExterno !== $esperadoExterno) {
            Redirect::back('form.empty_specify', ['campos' => 'tipo de serviço compatível com interno/externo'], 'error');
        }
    }

    private static function applyOutsourcePricingRules(
        Servico $oServico,
        ServicoRepository $servicoRepo,
        ?CasoReparacao $oCaso = null
    ): void
    {
        $tipoRepo = new TipoServicoRepository($servicoRepo->getTransaction());
        $tipo = $tipoRepo->getById((int)$oServico->getIdTipo());

        if ($tipo && $tipo->isOutsource()) {
            // For outsource services, persisted values must always remain zero.
            $oServico->setPreco(0.0);
            $oServico->setDesconto(0.0);
        }
    }


    public static function delete()
    {
        $id = $_POST['id'] ?? null;

        $db = DatabaseFactory::getTransaction();
        
        $oRepo = new ServicoRepository($db);
        $oServico = $oRepo->getById($id);

        if (!$oServico) {
            Redirect::back('servico.not_found', [], 'error');
        }

        // Buscar o caso de reparação para validar a policy
        $casoRepo = new CasoReparacaoRepository($db);
        $oCaso = $casoRepo->getById($oServico->getIdCasoReparacao());

        self::authorize('delete', $oServico, 'servico.delete_not_authorized', $oCaso);

        // Chamar método de validação da entidade
        try {
            $oServico->deletar();
        } catch (Exception $e) {
            Redirect::back($e->getMessage(), [], 'error');
        }
        
        if (!$oRepo->delete($id)) {
            Redirect::back('servico.delete_error', [], 'error');
        }
        
        Redirect::to('./../caso-detalhes?id=' . $oServico->getIdCasoReparacao(), 'servico.deleted', ['descricao' => $oServico->getDisplayName()], 'success');
    }

    public static function store(): void
    {
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        
        // ✔ Validate required fields
        if (empty($_POST['id_caso_reparacao']) || empty($_POST['descricao']) || empty($_POST['id_tipo'])) {
            Redirect::back('form.empty_specify', ['campos' => 'caso reparação, descrição ou tipo serviço'], 'error'); 
        }
        
        $data = $_POST;
        
        // ✔ Build Servico entity
        $oServico = new Servico($data);

        // Buscar o caso de reparação para validar a policy
        $db = DatabaseFactory::getTransaction();
        $casoRepo = new CasoReparacaoRepository($db);
        $oCaso = $casoRepo->getById($oServico->getIdCasoReparacao());

        if (!$oCaso) {
            Redirect::back('caso.not_found', [], 'error');
        }

        // ✔ Save to database via repository
        $oRepo = new ServicoRepository($db);
        self::authorize('store', $oServico, 'servico.store_not_authorized', $oCaso);

        $tipoRepo = new TipoServicoRepository($db);
        self::validateTipoExecucaoCompatibility($data, $tipoRepo);
        
        $validation = $oServico->validate();
        if ($validation !== true) {
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }

        self::applyOutsourcePricingRules($oServico, $oRepo, $oCaso);
        
        $idServico = $oRepo->add($oServico);
        $oServicoCriado = $oRepo->getById($idServico);
        
        // Integrate with diagxteam if assistencia_dxt is enabled
        try {
            $integrationService = new DiagxteamIntegrationService($db);
            $integrationService->processServiceCreation($oServicoCriado, $oCaso);
        } catch (Exception $e) {
            error_log("Diagxteam integration failed: " . $e->getMessage());
            // Continue even if integration fails - don't block the service creation
        }
        
        // ✔ Redirect back to caso detalhes
        Redirect::to('./../caso-detalhes?id=' . $oServico->getIdCasoReparacao(), 'servico.created', [], 'success');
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
        
        // ✔ Get existing servico
        $db = DatabaseFactory::getTransaction();
        $oRepo = new ServicoRepository($db);
        $oServicoExisting = $oRepo->getById($id);
        
        if (!$oServicoExisting) {
            Redirect::back('servico.not_found', [], 'error');
        }
        
        // Buscar o caso de reparação para validar a policy
        $casoRepo = new CasoReparacaoRepository($db);
        $oCaso = $casoRepo->getById($oServicoExisting->getIdCasoReparacao());

        if (!$oCaso) {
            Redirect::back('caso.not_found', [], 'error');
        }

        // ✔ Verify authorization before update
        self::authorize('update', $oServicoExisting, 'servico.update_not_authorized', $oCaso);
        
        // ✔ Validate required fields
        if (empty($_POST['id_caso_reparacao']) || empty($_POST['descricao']) || empty($_POST['id_tipo'])) {
            Redirect::back('form.empty_specify', ['campos' => 'caso reparação, descrição ou tipo serviço'], 'error'); 
        }
        
        $data = $_POST;
        
        // ✔ Build updated Servico entity
        $oServico = new Servico($data);
        $oServico->setIdTicketDiagx($oServicoExisting->getIdTicketDiagx());

        $tipoRepo = new TipoServicoRepository($db);
        self::validateTipoExecucaoCompatibility($data, $tipoRepo);
        
        if ($oServicoExisting->isOutsource() && !$oServico->isOutsource()) {
            $oServico->setIdTicketDiagx(null);
        }
        
        $validation = $oServico->validate();
        if ($validation !== true) {
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }

        self::applyOutsourcePricingRules($oServico, $oRepo, $oCaso);
        
        if (!$oRepo->edit($oServico)) {
            Redirect::back('servico.update_error', [], 'error');
        }
        
        Redirect::to('./../caso-detalhes?id=' . $oServico->getIdCasoReparacao(), 'servico.updated', ['descricao' => $oServico->getDisplayName()], 'success');
    }
}
