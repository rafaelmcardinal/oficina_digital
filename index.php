<?php

$uri = trim(str_replace('od/', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
session_start();

function buildDiagxteamUrl(string $path): string
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $diagxteamPath = realpath(__DIR__ . '/../diagxteam');

    if ($documentRoot && $diagxteamPath) {
        $normalizedRoot = str_replace('\\', '/', $documentRoot);
        $normalizedDiagxteam = str_replace('\\', '/', $diagxteamPath);

        if (strpos($normalizedDiagxteam, $normalizedRoot) === 0) {
            $relativeBase = trim(substr($normalizedDiagxteam, strlen($normalizedRoot)), '/');
            $basePath = $relativeBase === '' ? '' : '/' . $relativeBase;
            return $protocol . '://' . $host . $basePath . '/' . ltrim($path, '/');
        }
    }

    return $protocol . '://' . $host . '/' . ltrim($path, '/');
}

if (isset($_SESSION['u_uid']) && (($_SESSION['u_role'] ?? null) === 'client')) {
    require_once __DIR__ . '/database/DatabaseFactory.php';

    $db = DatabaseFactory::getTransaction();
    $user = $db->fetchOne('SELECT beta_od FROM users WHERE uid = ?', 's', (string)$_SESSION['u_uid']);
    $betaOd = $user['beta_od'] ?? null;

    if ($betaOd === null) {
        header('Location: ' . buildDiagxteamUrl('client/oficinaDigitalBeta.php'));
        exit();
    }

    if ((int)$betaOd !== 1) {
        header('Location: ' . buildDiagxteamUrl('client/home.php'));
        exit();
    }
}

switch ($uri) {

    // --- VIEW ROUTES ---
    case '':
        require __DIR__ . '/view/pages/dashboard.php';
        break;

    case 'dashboard':
        require __DIR__ . '/view/pages/dashboard.php';
        break;

    case 'clientes':
        require __DIR__ . '/view/pages/clientes.php';
        break;

    case 'cliente-delete':
        require __DIR__ . '/view/pages/cliente-delete.php';
        break;
    case 'cliente-create':
        require __DIR__ . '/view/pages/cliente-create.php';
        break;
    case 'cliente-update':
        require __DIR__ . '/view/pages/cliente-update.php';
        break;
    case 'cliente-detalhes':
        require __DIR__ . '/view/pages/cliente-detalhes.php';
        break;
    case 'veiculos':
        require __DIR__ . '/view/pages/veiculos.php';
        break;
    case 'veiculo-delete':
        require __DIR__ . '/view/pages/veiculo-delete.php';
        break;
    case 'veiculo-create':
        require __DIR__ . '/view/pages/veiculo-create.php';
        break;
    case 'veiculo-update':
        require __DIR__ . '/view/pages/veiculo-update.php';
        break;
    case 'casos':
        require __DIR__ . '/view/pages/casos.php';
        break;
    case 'caso-create':
        require __DIR__ . '/view/pages/caso-create.php';
        break;
    case 'caso-delete':
        require __DIR__ . '/view/pages/caso-delete.php';
        break;
    case 'caso-update':
        require __DIR__ . '/view/pages/caso-update.php';
        break;
    case 'caso-detalhes':
        require __DIR__ . '/view/pages/caso-detalhes.php';
        break;
    case 'servico-create':
        require __DIR__ . '/view/pages/servico-create.php';
        break;
    case 'servico-update':
        require __DIR__ . '/view/pages/servico-update.php';
        break;
    case 'servico-delete':
        require __DIR__ . '/view/pages/servico-delete.php';
        break;
    // --- ACTION ROUTES ---
    
    case 'ajax/veiculos':
        require __DIR__ . '/view/includes/ajax/getVeiculos.php';
        break;
   
    case 'cliente/delete':
        require_once __DIR__ . '/controllers/ClienteController.php';
        ClienteController::delete();
        break;

    case 'cliente/store':
        require_once __DIR__ . '/controllers/ClienteController.php';
        ClienteController::store();
        break;

    case 'cliente/update':
        require_once __DIR__ . '/controllers/ClienteController.php';
        ClienteController::update();
        break;

    case 'veiculo/delete':
        require_once __DIR__ . '/controllers/VeiculoClienteController.php';
        VeiculoClienteController::delete();
        break;
    case 'veiculo/store':
        require_once __DIR__ . '/controllers/VeiculoClienteController.php';
        VeiculoClienteController::store();
        break;
    case 'veiculo/update':
        require_once __DIR__ . '/controllers/VeiculoClienteController.php';
        VeiculoClienteController::update();
        break;
    case 'caso/delete':
        require_once __DIR__ . '/controllers/CasoReparacaoController.php';
        CasoReparacaoController::delete();
        break;
    case 'caso/store':
        require_once __DIR__ . '/controllers/CasoReparacaoController.php';
        CasoReparacaoController::store();
        break;
    case 'caso/update':
        require_once __DIR__ . '/controllers/CasoReparacaoController.php';
        CasoReparacaoController::update();
        break;
    case 'caso/pdf':
        require_once __DIR__ . '/controllers/CasoReparacaoController.php';
        CasoReparacaoController::downloadPdf();
        break;
    case 'servico/delete':
        require_once __DIR__ . '/controllers/ServicoController.php';
        ServicoController::delete();
        break;
    case 'servico/store':
        require_once __DIR__ . '/controllers/ServicoController.php';
        ServicoController::store();
        break;
    case 'servico/update':
        require_once __DIR__ . '/controllers/ServicoController.php';
        ServicoController::update();
        break;
    
    case 'transicao':
        require_once __DIR__ . '/controllers/TransicaoEstadoController.php';
        require_once __DIR__ . '/view/Redirect.php';
        require_once __DIR__ . '/policies/Gate.php';
        
        // Validar parâmetros
        if (!isset($_GET['entidade']) || !isset($_GET['id']) || !isset($_GET['estado'])) {
            Redirect::to('./', 'missing_params', [], 'warning');
        }
        
        $entidade = $_GET['entidade'];
        $id = (int)$_GET['id'];
        $novoEstado = $_GET['estado'];
        
        // Mapear nome da entidade para prefixo de mensagem
        $messagePrefix = match($entidade) {
            'CasoReparacao' => 'caso',
            'Servico' => 'servico',
            default => strtolower($entidade)
        };
        
        // Validar entidade permitida
        $entidadesPermitidas = ['CasoReparacao', 'Servico'];
        if (!in_array($entidade, $entidadesPermitidas)) {
            Redirect::back('invalid_entity', [], 'error');
        }
        
        // Carregar entidade para verificar permissões
        $repositoryClass = $entidade . 'Repository';
        require_once __DIR__ . '/repository/' . $repositoryClass . '.php';
        
        $db = DatabaseFactory::getTransaction();
        $repo = new $repositoryClass($db);
        $entity = $repo->getById($id);
        
        if (!$entity) {
            Redirect::back($messagePrefix . '.not_found', [], 'error');
        }
        
        // Verificar autorização
        if (!Gate::allows('update', $entity)) {
            Redirect::back($messagePrefix . '.update_not_authorized', [], 'error');
        }
        
        // Processar transição
        $controller = new TransicaoEstadoController($db);
        $result = $controller->processTransition($entidade, $id, $novoEstado);
        
        if ($result['success']) {
            Redirect::back($messagePrefix . '.transition_success', [], 'success');
        } else {
            $params = $result['params'] ?? [];
            Redirect::back($result['message'], $params, 'error');
        }
        break;
        
    // --- 404 ---
    default:
        http_response_code(404);
        echo "404 Not Found: $uri";
        break;
}
