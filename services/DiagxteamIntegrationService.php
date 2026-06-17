<?php

require_once __DIR__ . '/../repository/CasoReparacaoRepository.php';
require_once __DIR__ . '/../entity/CasoReparacao.php';
require_once __DIR__ . '/../entity/Servico.php';
require_once __DIR__ . '/../policies/Auth.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';

/**
 * Service to integrate OD system with Diagxteam
 * Creates casos and actions in diagxteam database when services are created
 * Uses the same database connection as the OD system
 */
class DiagxteamIntegrationService
{
    private DBTransaction $transaction;
    private mysqli $conn;
    
    /**
     * Constructor - uses existing database connection
     */
    public function __construct(?DBTransaction $transaction = null)
    {
        $this->transaction = $transaction ?? DatabaseFactory::getTransaction();
        $this->conn = $this->transaction->getConnection();
    }

    /**
     * Process service creation - create caso and action in diagxteam if needed
     * 
     * @param Servico $oServico The service that was created
     * @param CasoReparacao $oCasoReparacao The caso de reparacao associated with the service
     * @return bool Success status
     */
    public function processServiceCreation(Servico $oServico, CasoReparacao $oCasoReparacao): bool
    {
        try {
            // Get tipo servico to check if it requires diagxteam integration
            $oTipoServico = $oServico->getTipo();
            if (!$oTipoServico || !$oTipoServico->getAssistenciaDxt()) {
                // This service type doesn't require diagxteam integration
                return true;
            }

            // Check if caso already exists in diagxteam
            $idCasoDiagx = $oCasoReparacao->getIdCasoDiagx();

            if (!$idCasoDiagx) {
                // Buscar caso suspenso na diagxteam para este cliente/veículo
                $idVeiculo = $oCasoReparacao->getIdVeiculo();
                $clientUid = Auth::userId();
                $sqlSuspenso = "SELECT id FROM caso WHERE estado != 'finished' ";
                if ($idVeiculo) {
                    $sqlSuspenso .= " AND id_veiculo = '" . intval($idVeiculo) . "'";
                }
                $sqlSuspenso .= " AND client_uid = '" . intval($clientUid) . "' ORDER BY data_inicio DESC LIMIT 1";
                $resultSuspenso = mysqli_query($this->conn, $sqlSuspenso);
                if ($resultSuspenso && mysqli_num_rows($resultSuspenso) > 0) {
                    $rowSuspenso = mysqli_fetch_assoc($resultSuspenso);
                    $idCasoDiagx = $rowSuspenso['id'];
                    // Reabrir caso (setar estado para 'pending')
                    $sqlReabrir = "UPDATE caso SET estado = 'pending' WHERE id = '" . intval($idCasoDiagx) . "'";
                    mysqli_query($this->conn, $sqlReabrir);
                    // Atualizar od_casos_reparacao
                    $this->updateCasoReparacaoWithDiagxId($oCasoReparacao->getId(), $idCasoDiagx);
                } else {
                    // Criar novo caso em diagxteam
                    $idCasoDiagx = $this->createCasoDiagxteam($oCasoReparacao);
                    if (!$idCasoDiagx) {
                        throw new Exception("Failed to create caso in diagxteam");
                    }
                    // Update caso_reparacao with the new diagxteam caso id
                    $this->updateCasoReparacaoWithDiagxId($oCasoReparacao->getId(), $idCasoDiagx);
                }
            }

            // Associate default STP to caso if it exists and not already associated
            $idStpDefault = $oTipoServico->getIdStpDefault();
            if ($idStpDefault) {
                $this->associateStpToCaso($idCasoDiagx, $idStpDefault);
            }

            // Create action in diagxteam
            $tipoAcao = $oTipoServico->getTipoAcao() ?? 'Nota';
            $idTicketDiagx = $this->createAcaoDiagxteam($idCasoDiagx, $tipoAcao, $oServico->getDescricao());
            if (!$idTicketDiagx) {
                throw new Exception("Failed to create action in diagxteam");
            }

            $oServico->setIdTicketDiagx($idTicketDiagx);

            if ($oServico->getId()) {
                $this->updateServicoWithDiagxTicket($oServico->getId(), $idTicketDiagx);
            }

            return true;
        } catch (Exception $e) {
            error_log("DiagxteamIntegrationService error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a new caso in diagxteam database
     * 
     * @param CasoReparacao $oCasoReparacao The caso de reparacao to create in diagxteam
     * @return int|null The ID of the created caso, or null on failure
     */
    private function createCasoDiagxteam(CasoReparacao $oCasoReparacao): ?int
    {
        // Get next available ID
        $sqlId = "SELECT MAX(id)+1 AS id FROM caso";
        $resultId = mysqli_query($this->conn, $sqlId);
        $rowId = mysqli_fetch_assoc($resultId);
        $idCaso = $rowId['id'] ?? 1;

        // Get veiculo information
        $oVeiculo = $oCasoReparacao->getVeiculo();
        $idVeiculo = $oVeiculo ? $oVeiculo->getId() : null;
        
        // Prepare data
        $objetivo = mysqli_real_escape_string($this->conn, $oCasoReparacao->getDescricao());
        $dataInicio = date('Y-m-d');
        $estado = 'pending'; // Default estado
        
        // Get current user as client_uid (or fallback to default expert user '9')
        $clientUid = Auth::userId();
        $createdBy = Auth::userId(); // Track who created the caso
        
        // Create caso
        $sql = "INSERT INTO caso (id, client_uid, id_veiculo, objetivo, estado, data_inicio, created_by) 
                VALUES ('$idCaso', '$clientUid', " . ($idVeiculo ? "'$idVeiculo'" : "NULL") . ", '$objetivo', '$estado', '$dataInicio', '$createdBy')";
        
        if (!mysqli_query($this->conn, $sql)) {
            error_log("Error creating caso in diagxteam: " . mysqli_error($this->conn));
            return null;
        }

        // Add current user (or default expert) to caso
        $expertUid = Auth::userId();
        $sqlExpert = "INSERT INTO caso_expert (id_caso, uid_expert) VALUES ('$idCaso', '$expertUid')";
        mysqli_query($this->conn, $sqlExpert);

        return $idCaso;
    }

    /**
     * Create an action (ticket) in diagxteam database
     * 
     * @param int $idCasoDiagx The diagxteam caso ID
     * @param string $tipoAcao The action type
     * @param string $observacao The action description
     * @return bool Success status
     */
    private function createAcaoDiagxteam(int $idCasoDiagx, string $tipoAcao, string $observacao): ?string
    {
        $tipo = mysqli_real_escape_string($this->conn, $tipoAcao);
        $obs = mysqli_real_escape_string($this->conn, $observacao);
        $data = date('Y-m-d H:i:s');
        
        // Generate ID based on action type (following diagxteam pattern)
        $idAcao = $this->generateActionId($tipoAcao);
        
        if (!$idAcao) {
            error_log("Error generating action ID for type: " . $tipoAcao);
            return null;
        }
        
        $sql = "INSERT INTO tickets (id, id_caso, tipo, observacao, data) 
                VALUES ('$idAcao', '$idCasoDiagx', '$tipo', '$obs', '$data')";
        
        if (!mysqli_query($this->conn, $sql)) {
            error_log("Error creating action in diagxteam: " . mysqli_error($this->conn));
            return null;
        }
        
        return $idAcao;
    }

    private function updateServicoWithDiagxTicket(int $idServico, string $idTicketDiagx): bool
    {
        $sql = "UPDATE od_servicos SET id_ticket_diagx = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error preparing statement to update servico ticket: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param('si', $idTicketDiagx, $idServico);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    private function getTicketValorTotal(string $ticketId): float
    {
        $sql = "SELECT COALESCE(SUM((tp.preco - ((tp.desconto / 100) * tp.preco)) * tp.quantidade), 0) AS total
                FROM ticket_produto tp
                WHERE tp.ticket_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error preparing statement to calculate ticket total: " . $this->conn->error);
            return 0.0;
        }

        $stmt->bind_param('s', $ticketId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return round((float)($row['total'] ?? 0), 2);
    }

    private function getTicketValorBaseTotal(string $ticketId): float
    {
        $sql = "SELECT COALESCE(SUM(tp.preco * tp.quantidade), 0) AS total
                FROM ticket_produto tp
                WHERE tp.ticket_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error preparing statement to calculate ticket base total: " . $this->conn->error);
            return 0.0;
        }

        $stmt->bind_param('s', $ticketId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return round((float)($row['total'] ?? 0), 2);
    }

    public function calculateOutsourceServicoPrice(Servico $oServico, CasoReparacao $oCasoReparacao): array
    {
        $idCasoDiagx = $oCasoReparacao->getIdCasoDiagx();
        $idTicketDiagx = $oServico->getIdTicketDiagx();

        $emptyResult = [
            'preco' => 0.0,
            'desconto' => 0.0,
            'preco_com_desconto' => 0.0,
            'preco_final' => 0.0,
        ];

        if (!$idCasoDiagx || !$idTicketDiagx) {
            return $emptyResult;
        }

        $sql = "SELECT COUNT(*) AS total FROM tickets WHERE id = ? AND id_caso = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error preparing statement to validate ticket ownership: " . $this->conn->error);
            return $emptyResult;
        }

        $stmt->bind_param('si', $idTicketDiagx, $idCasoDiagx);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!isset($row['total']) || (int)$row['total'] === 0) {
            return $emptyResult;
        }

        $precoBase = $this->getTicketValorBaseTotal($idTicketDiagx);
        $precoComDesconto = $this->getTicketValorTotal($idTicketDiagx);

        $desconto = 0.0;
        if ($precoBase > 0) {
            $desconto = round((($precoBase - $precoComDesconto) / $precoBase) * 100, 2);
        }

        $margem = (float)($oServico->getMargem() ?? 0.0);
        $precoFinal = round($precoComDesconto * (1 + $margem / 100), 2);

        return [
            'preco' => $precoBase,
            'desconto' => $desconto,
            'margem' => $margem,
            'preco_com_desconto' => $precoComDesconto,
            'preco_final' => $precoFinal,
        ];
    }

    /**
     * Generate action ID based on type following diagxteam pattern
     * Format: PREFIX + 6-digit sequential number (e.g., AL000001, NT000002)
     * 
     * @param string $tipoAcao The action type
     * @return string|null The generated ID, or null on failure
     */
    private function generateActionId(string $tipoAcao): ?string
    {
        // Map action types to prefixes
        $prefixMap = [
            'Ação local' => 'AL',
            'Nota' => 'NT',
            'Ligação online' => 'LO',
            'DXT Data Request' => 'DR',
            'Recolha/Envio' => 'RE',
            'Assistência Remota' => 'AR'
        ];
        
        $prefix = $prefixMap[$tipoAcao] ?? 'NT'; // Default to NT (Nota) if type not found
        
        // Get the last ID for this prefix
        $sqlId = "SELECT id FROM tickets WHERE id LIKE '{$prefix}%' ORDER BY id DESC LIMIT 1";
        $resultId = mysqli_query($this->conn, $sqlId);
        
        if (!$resultId) {
            error_log("Error querying last action ID: " . mysqli_error($this->conn));
            return null;
        }
        
        if (mysqli_num_rows($resultId) > 0) {
            $rowId = mysqli_fetch_assoc($resultId);
            $lastId = $rowId['id'];
            
            // Extract the numeric part (everything after the prefix)
            $cont = intval(substr($lastId, 2));
            $contFormatado = sprintf("%06d", $cont + 1);
            $idAcao = $prefix . $contFormatado;
        } else {
            // First ID for this prefix
            $idAcao = $prefix . "000001";
        }
        
        return $idAcao;
    }

    /**
     * Update caso_reparacao with the diagxteam caso ID
     * 
     * @param int $idCasoReparacao The ID of the caso de reparacao
     * @param int $idCasoDiagx The diagxteam caso ID
     * @return bool Success status
     */
    private function updateCasoReparacaoWithDiagxId(int $idCasoReparacao, int $idCasoDiagx): bool
    {
        $sql = "UPDATE od_casos_reparacao SET id_caso_diagx = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            error_log("Error preparing statement to update caso_reparacao: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param('ii', $idCasoDiagx, $idCasoReparacao);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }

    /**
     * Associate STP to caso if not already associated
     * 
     * @param int $idCasoDiagx The diagxteam caso ID
     * @param int $idStp The STP ID to associate
     * @return bool Success status
     */
    private function associateStpToCaso(int $idCasoDiagx, int $idStp): bool
    {
        // Check if association already exists
        $sqlCheck = "SELECT id FROM caso_stp WHERE id_caso = ? AND id_stp = ?";
        $stmtCheck = $this->conn->prepare($sqlCheck);
        
        if (!$stmtCheck) {
            error_log("Error preparing statement to check caso_stp: " . $this->conn->error);
            return false;
        }
        
        $stmtCheck->bind_param('ii', $idCasoDiagx, $idStp);
        $stmtCheck->execute();
        $stmtCheck->store_result();
        
        // If association already exists, skip
        if ($stmtCheck->num_rows > 0) {
            $stmtCheck->close();
            return true;
        }
        $stmtCheck->close();
        
        // Create association
        $sqlInsert = "INSERT INTO caso_stp (id_caso, id_stp) VALUES (?, ?)";
        $stmtInsert = $this->conn->prepare($sqlInsert);
        
        if (!$stmtInsert) {
            error_log("Error preparing statement to insert caso_stp: " . $this->conn->error);
            return false;
        }
        
        $stmtInsert->bind_param('ii', $idCasoDiagx, $idStp);
        $result = $stmtInsert->execute();
        $stmtInsert->close();
        
        return $result;
    }

    /**
     * Check if a caso in diagxteam has been initiated (has actions/tickets with products/values)
     * A caso is considered initiated when it has associated actions with products/values
     * Excludes cases in 'pending' state
     * 
     * @param int $idCasoDiagx The diagxteam caso ID
     * @return bool True if the caso has been initiated (has actions with products), false otherwise
     */
    public function hasCasoInitiated(int $idCasoDiagx): bool
    {
        try {
            $sql = "SELECT COUNT(*) as total FROM tickets t 
                    INNER JOIN ticket_produto tp ON t.id = tp.ticket_id 
                    INNER JOIN caso c ON t.id_caso = c.id
                    WHERE t.id_caso = ? AND c.estado = 'pending'";
            $stmt = $this->conn->prepare($sql);
            
            if (!$stmt) {
                error_log("Error preparing statement to check caso actions: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param('i', $idCasoDiagx);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
            return isset($row['total']) && $row['total'] > 0;
        } catch (Exception $e) {
            error_log("Error checking caso initiation: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Close a caso in diagxteam by setting its estado to 'finished'
     * Used when a service/caso de reparacao is cancelled and the diagxteam caso has no values
     * 
     * @param int $idCasoDiagx The diagxteam caso ID
     * @return bool Success status
     */
    public function closeCasoDiagxteam(int $idCasoDiagx): bool
    {
        try {
            $sql = "UPDATE caso SET estado = 'finished', data_conclusao = ?, conclusao = ? WHERE id = ?";
            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                error_log("Error preparing statement to close caso diagxteam: " . $this->conn->error);
                return false;
            }

            $dataConclusao = date('Y-m-d');
            $conclusao = 'Terminado pelo cliente';
            $stmt->bind_param('ssi', $dataConclusao, $conclusao, $idCasoDiagx);
            $result = $stmt->execute();
            $stmt->close();

            return $result;
        } catch (Exception $e) {
            error_log("Error closing caso diagxteam: " . $e->getMessage());
            return false;
        }
    }
}
