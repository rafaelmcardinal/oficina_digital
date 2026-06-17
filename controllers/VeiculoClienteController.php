<?php

require_once __DIR__ . '/../repository/VeiculoClienteRepository.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../view/Redirect.php';
require_once __DIR__ . '/BaseController.php';
        require_once __DIR__ . '/../services/VeiculoService.php';

class VeiculoClienteController extends BaseController
{
 
    public static function delete()
    {

        $id = $_POST['id'] ?? null;

        $db = DatabaseFactory::getTransaction();
        
        $oRepo = new VeiculoClienteRepository($db);
        $oClienteVeiculo = $oRepo->getById($id);

        self::authorize('delete',$oClienteVeiculo,'veiculo.delete_not_authorized');
        if(!$oRepo->delete($id)){
            Redirect::to('./../veiculos','veiculo.delete_error',[],'error');
        }
        Redirect::to('./../veiculos','veiculo.deleted',['nome' => $oClienteVeiculo->getDisplayName()],'success');
    }

  public static function store(): void
    {
        // require auth
        self::requireAuth();
        $userId = Auth::userId();
        self::authorize('store', new VeiculoCliente(), 'veiculo.create_not_authrorized');
        // collect input (no normalization)
        error_log('VeiculoClienteController::store $_POST keys: ' . json_encode(array_keys($_POST)));
        error_log('VeiculoClienteController::store $_POST: ' . json_encode($_POST));
        $input = [
            'cliente_id' => $_POST['id_cliente'] ?? null,
            'id_marca'      => $_POST['veiculo-versao-modelo-marca-id'] ?? null,
            'id_modelo'     => $_POST['veiculo-versao-modelo-id'] ?? null,
            'matricula'  => $_POST['veiculo-matricula'] ?? null,
            'vin'        => $_POST['veiculo-vin'] ?? null,
            'ano'        => $_POST['veiculo-ano'] ?? null,
            'user_id'    => $userId,
        ];
        error_log('VeiculoClienteController::store input: ' . json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // minimal required check for client
        if (empty($input['cliente_id'])) {
            Redirect::back('form.empty_specify', ['campos' => 'cliente'], 'error');
        }


        try {
            
            $service = new VeiculoService();

            $idVeiculo = $service->createVehicle($input);

            Redirect::to('./../veiculos', 'veiculo.created', [], 'success');
        } catch (DomainException $d) {
            $msg = $d->getMessage();
            // If message is JSON payload (entity validation), decode and use Redirect::back with msg/params
            $decoded = json_decode($msg, true);
            if (is_array($decoded) && isset($decoded['msg'])) {
                $params = $decoded['params'] ?? [];
                Redirect::back($decoded['msg'], $params, 'error');
            }

            // Otherwise treat as message key
            Redirect::back($msg, [], 'error');
        } catch (Throwable $e) {
            error_log('VeiculoClienteController::store unexpected: ' . $e->getMessage());
            Redirect::back('server.error', [], 'error');
        }
    }

    public static function update(): void
    {
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        $userId = Auth::userId();
        
        // ✔ Validate required fields
        if (empty($_POST['id']) || empty($_POST['veiculo-matricula']) || empty($_POST['veiculo-vin'])) {
            Redirect::back('form.empty_specify', ['campos' => 'matrícula, VIN'], 'error'); 
        }
        
        $input = [
            'id'              => $_POST['id'] ?? null,
            'id_versao'       => $_POST['veiculo-versao-id'] ?? null,
            'matricula'       => $_POST['veiculo-matricula'] ?? null,
            'vin'             => $_POST['veiculo-vin'] ?? null,
            'ano'             => $_POST['veiculo-ano'] ?? null,
            'cliente_id' => $_POST['id_cliente'] ?? null,
            'id_marca'      => $_POST['veiculo-versao-modelo-marca-id'] ?? null,
            'id_modelo'     => $_POST['veiculo-versao-modelo-id'] ?? null,
            'user_id'         => $userId,
        ];
        
        // ✔ Build VeiculoCliente entity and verify ownership
        $db = DatabaseFactory::getTransaction();
        $oRepo = new VeiculoClienteRepository($db);
        $oVeiculo = $oRepo->getById($input['id']);
        
        if (!$oVeiculo) {
            Redirect::back('veiculo.not_found', [], 'error');
        }
        
        self::authorize('update', $oVeiculo);
        
        try {
            $service = new VeiculoService();
            $service->updateVehicle($input);
            Redirect::to('./../veiculos', 'veiculo.updated', [], 'success');
        } catch (DomainException $d) {
            $msg = $d->getMessage();
            $decoded = json_decode($msg, true);
            if (is_array($decoded) && isset($decoded['msg'])) {
                $params = $decoded['params'] ?? [];
                Redirect::back($decoded['msg'], $params, 'error');
            }
            Redirect::back($msg, [], 'error');
        } catch (Throwable $e) {
            error_log('VeiculoClienteController::update unexpected: ' . $e->getMessage());
            Redirect::back('server.error', [], 'error');
        }
    }
}
