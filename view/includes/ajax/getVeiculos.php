<?php
error_reporting(0);
ini_set('display_errors', 0);

// Clean any output buffer before starting
while (ob_get_level()) {
    ob_end_clean();
}

ob_start();

try {
    require_once __DIR__ . '/../../../repository/VeiculoRepository.php';
    require_once __DIR__ . '/../../../entity/Veiculo.php';
    require_once __DIR__ . '/../../../database/DatabaseFactory.php';
    require_once __DIR__ . '/../../../policies/Auth.php';

    // Get authenticated user
    $uid = Auth::userId();
    if ($uid === null) {
        throw new Exception('Not authenticated');
    }

    $clienteId = $_GET['id_cliente'] ?? null;
    $vin = $_GET['vin'] ?? null;
    $matricula = $_GET['matricula'] ?? null;

    $db = DatabaseFactory::getTransaction();
    $repo = new VeiculoRepository($db);
    $options = [];

    // Search by Cliente (only user's vehicles through veiculo_cliente)
    if ($clienteId) {
        $sql = "SELECT v.* FROM veiculos v 
                INNER JOIN od_veiculo_cliente vc ON v.id = vc.id_veiculo
                WHERE vc.id_cliente = ?";
        $stmt = $db->getConnection()->prepare($sql);
        $stmt->bind_param('i', $clienteId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            try {
                $veiculo = new \Veiculo($row);
                
                $versao = $veiculo->getVersao();
                $modelo = $versao ? $versao->getModelo() : null;

                $options[] = [
                    'id' => $veiculo->getId(),
                    'id_cliente' => (int)$clienteId,
                    'text' => $veiculo->getDisplayName(),
                    'vin' => $veiculo->getVin(),
                    'matricula' => $veiculo->getMatricula(),
                    'ano' => $veiculo->getAno(),
                    'id_modelo' => $modelo?->getId(),
                    'id_marca' => $modelo?->getIdMarca()
                ];
            } catch (Exception $e) {
                continue;
            }
        }
    }
    // Search by VIN (all vehicles in database)
    else if ($vin) {
        $searchVin = '%' . $vin . '%';
        $sql = "SELECT v.*, vc.id_cliente, c.nome AS cliente_nome
            FROM veiculos v
            INNER JOIN od_veiculo_cliente vc ON v.id = vc.id_veiculo
            INNER JOIN od_clientes c ON c.id = vc.id_cliente
            WHERE c.user_id = ? AND v.vin LIKE ? AND v.vin IS NOT NULL AND v.vin != ''
            ORDER BY v.id DESC
            LIMIT 20";
        $stmt = $db->getConnection()->prepare($sql);
        $stmt->bind_param('is', $uid, $searchVin);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            try {
                $veiculo = new \Veiculo($row);
                $vinDisplay = $veiculo->getVin() ?: 'N/A';
                
                $versao = $veiculo->getVersao();
                $modelo = $versao ? $versao->getModelo() : null;

                $options[] = [
                    'id' => $veiculo->getId(),
                    'id_cliente' => (int)$row['id_cliente'],
                    'text' => $veiculo->getDisplayName() . ' (Cliente: ' . ($row['cliente_nome'] ?? 'N/A') . ', VIN: ' . $vinDisplay . ')',
                    'vin' => $veiculo->getVin(),
                    'matricula' => $veiculo->getMatricula(),
                    'ano' => $veiculo->getAno(),
                    'id_modelo' => $modelo?->getId(),
                    'id_marca' => $modelo?->getIdMarca()
                ];
            } catch (Exception $e) {
                continue;
            }
        }
    }
    // Search by Matricula (all vehicles in database)
    else if ($matricula) {
        $searchMatricula = '%' . $matricula . '%';
        $sql = "SELECT v.*, vc.id_cliente, c.nome AS cliente_nome
            FROM veiculos v
            INNER JOIN od_veiculo_cliente vc ON v.id = vc.id_veiculo
            INNER JOIN od_clientes c ON c.id = vc.id_cliente
            WHERE c.user_id = ? AND v.matricula LIKE ?
            ORDER BY v.id DESC
            LIMIT 20";
        $stmt = $db->getConnection()->prepare($sql);
        $stmt->bind_param('is', $uid, $searchMatricula);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            try {
                $veiculo = new \Veiculo($row);
                
                $versao = $veiculo->getVersao();
                $modelo = $versao ? $versao->getModelo() : null;

                $options[] = [
                    'id' => $veiculo->getId(),
                    'id_cliente' => (int)$row['id_cliente'],
                    'text' => $veiculo->getDisplayName() . ' (Cliente: ' . ($row['cliente_nome'] ?? 'N/A') . ', Matrícula: ' . $veiculo->getMatricula() . ')',
                    'vin' => $veiculo->getVin(),
                    'matricula' => $veiculo->getMatricula(),
                    'ano' => $veiculo->getAno(),
                    'id_modelo' => $modelo?->getId(),
                    'id_marca' => $modelo?->getIdMarca()
                ];
            } catch (Exception $e) {
                continue;
            }
        }
    }

    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode($options);

} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
exit;
