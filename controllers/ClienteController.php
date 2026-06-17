<?php

require_once __DIR__ . '/../repository/ClienteRepository.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../view/Redirect.php';
require_once __DIR__ . '/BaseController.php';

class ClienteController extends BaseController
{
 
    public static function delete()
    {

        $id = $_POST['id'] ?? null;

        $db = DatabaseFactory::getTransaction();
        
        $oRepo = new ClienteRepository($db);
        $oCliente = $oRepo->getById($id);

        self::authorize('delete',$oCliente,'cliente.delete_not_authorized');
        if(!$oRepo->delete($id)){
                    Redirect::to('./../clientes','cliente.delete_error',[],'error');
        }
        Redirect::to('./../clientes','cliente.deleted',['nome' => $oCliente->getNome()],'success');
    }

    public static function store(): void
    {
        
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        $userId = Auth::userId();
        // ✔ Validate required fields (very basic validation, baby)
        if (empty($_POST['nome']) || empty($_POST['email'])) {
            Redirect::back('form.empty_specify', ['campos' => 'nome ou email'], 'error'); 
        }
        $data = $_POST;
        $data['user_id'] = $userId;
        // ✔ Build Cliente entity
        $oCliente = new Cliente($data);

        // ✔ Save to database via repository
        $db = DatabaseFactory::getTransaction();
        $oRepo = new ClienteRepository($db);
        self::authorize('store',$oCliente);
        $validation = $oCliente->validate($oRepo);
        if($validation !== true){
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }
        $oRepo->add($oCliente);
        // ✔ Redirect back to list
        Redirect::to('./../clientes','cliente.created', [], 'success');
    }

    public static function update(): void
    {
        
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        $userId = Auth::userId();
        // ✔ Validate required fields (very basic validation, baby)
        if (empty($_POST['nome']) || empty($_POST['email'])) {
            Redirect::back('form.empty_specify', ['campos' => 'nome ou email'], 'error'); 
        }
        $data = $_POST;
        $data['user_id'] = $userId;
        // ✔ Build Cliente entity
        $oCliente = new Cliente($data);

        // ✔ Save to database via repository
        $db = DatabaseFactory::getTransaction();
        $oRepo = new ClienteRepository($db);
        self::authorize('update',$oCliente);
        $validation = $oCliente->validate($oRepo);
        if($validation !== true){
            Redirect::back($validation['msg'], $validation['params'], 'error');
        }
        $oRepo->edit($oCliente);
        // ✔ Redirect back to list
        Redirect::to('./../clientes','cliente.updated', [], 'success');
    }

    public static function detalhes(): array
    {
        // ✔ Ensure user is authenticated
        self::requireAuth(); 
        $userId = Auth::userId();
        
        // ✔ Get cliente ID
        $id = $_GET['id'] ?? null;
        if (!$id) {
            Redirect::to('./../clientes','error.not_found', [], 'error');
        }

        // ✔ Fetch cliente
        $db = DatabaseFactory::getTransaction();
        $oClienteRepo = new ClienteRepository($db);
        $oCliente = $oClienteRepo->getById($id);
        
        if (!$oCliente) {
            Redirect::to('./../clientes','error.not_found', [], 'error');
        }

        // ✔ Authorization check
        self::authorize('view',$oCliente);

        return [
            'cliente' => $oCliente
        ];
    }
}
