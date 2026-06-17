<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/CasoReparacao.php';

class CasoReparacaoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_casos_reparacao';
    protected string $modelClass = CasoReparacao::class;

    // --- Fetch ---
    public function getByUser($userId): array
    {
        $sql = "SELECT cr.* FROM {$this->table} cr
                WHERE cr.created_by = ?
                ORDER BY cr.created_at DESC";
        
        $stmt = $this->transaction->getConnection()->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $casos = [];
        while ($row = $result->fetch_assoc()) {
            $casos[] = new $this->modelClass($row);
        }
        
        return $casos;
    }

    public function getByVeiculo($idVeiculo): array
    {
        return $this->get([
            ['id_veiculo', '=', $idVeiculo]
        ], ['created_at' => 'DESC']);
    }

    public function getByCliente($clienteId): array
    {
        $sql = "SELECT cr.* FROM {$this->table} cr
            WHERE cr.id_cliente = ?
            ORDER BY cr.created_at DESC";
        
        $stmt = $this->transaction->getConnection()->prepare($sql);
        $stmt->bind_param('i', $clienteId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $casos = [];
        while ($row = $result->fetch_assoc()) {
            $casos[] = new $this->modelClass($row);
        }
        
        return $casos;
    }

    public function getSuspensosByUser($userId): array
    {
        $sql = "SELECT cr.* FROM {$this->table} cr
                INNER JOIN od_estados e ON e.id = cr.id_estado
                WHERE cr.created_by = ?
                  AND e.nome_entidade = 'CasoReparacao'
                  AND e.codigo = 'SUSPENSO'
                ORDER BY cr.created_at DESC";

        $stmt = $this->transaction->getConnection()->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $casos = [];
        while ($row = $result->fetch_assoc()) {
            $casos[] = new $this->modelClass($row);
        }

        return $casos;
    }

    public function getAbertosByUser($userId): array
    {
        $sql = "SELECT cr.* FROM {$this->table} cr
                INNER JOIN od_estados e ON e.id = cr.id_estado
                WHERE cr.created_by = ?
                  AND e.nome_entidade = 'CasoReparacao'
                  AND e.final = 0
                  AND e.codigo <> 'SUSPENSO'
                ORDER BY cr.created_at DESC";

        $stmt = $this->transaction->getConnection()->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $casos = [];
        while ($row = $result->fetch_assoc()) {
            $casos[] = new $this->modelClass($row);
        }

        return $casos;
    }

    public function existsActiveByVeiculo(int $idVeiculo, ?int $excludeCasoId = null): bool
    {
        $sql = "SELECT 1
                FROM {$this->table} cr
                INNER JOIN od_estados e ON e.id = cr.id_estado
                WHERE cr.id_veiculo = ?
                  AND e.nome_entidade = 'CasoReparacao'
                  AND e.final = 0";

        if ($excludeCasoId !== null) {
            $sql .= " AND cr.id <> ?";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->transaction->getConnection()->prepare($sql);
        if ($excludeCasoId !== null) {
            $stmt->bind_param('ii', $idVeiculo, $excludeCasoId);
        } else {
            $stmt->bind_param('i', $idVeiculo);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        return (bool)$result->fetch_assoc();
    }

    public function getFechadosResumoByUserAndPeriod(int $userId, string $inicio, string $fim): array
    {
        $sql = "SELECT
                    COUNT(DISTINCT cr.id) AS total_casos,
                    COALESCE(SUM(COALESCE(s.preco, 0) * (1 - (COALESCE(s.desconto, 0) / 100)) * (1 + (COALESCE(s.margem, 0) / 100))), 0) AS total_valor
                FROM {$this->table} cr
                LEFT JOIN od_servicos s ON s.id_caso_reparacao = cr.id
                WHERE cr.created_by = ?
                  AND cr.data_fecho IS NOT NULL
                  AND cr.data_fecho >= ?
                  AND cr.data_fecho < ?";

        $stmt = $this->transaction->getConnection()->prepare($sql);
        $stmt->bind_param('iss', $userId, $inicio, $fim);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc() ?: ['total_casos' => 0, 'total_valor' => 0];

        return [
            'total_casos' => (int)($row['total_casos'] ?? 0),
            'total_valor' => (float)($row['total_valor'] ?? 0),
        ];
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}
