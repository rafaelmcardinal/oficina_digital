<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Estado.php';

class EstadoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_estados';
    protected string $modelClass = Estado::class;

    // --- Fetch ---
    
    /**
     * Get all estados for a specific entity
     *
     * @param string $nomeEntidade Entity name (e.g., 'CasoReparacao', 'Servico')
     * @return array Array of Estado instances
     */
    public function getByEntity(string $nomeEntidade): array
    {
        return $this->get([['nome_entidade', '=', $nomeEntidade]], ['codigo' => 'ASC']);
    }

    /**
     * Get estado by codigo and entity name
     *
     * @param string $codigo Estado code
     * @param string $nomeEntidade Entity name
     * @return Estado|null Estado instance or null
     */
    public function getByCodigo(string $codigo, string $nomeEntidade): ?Estado
    {
        return $this->getOne([
            ['codigo', '=', $codigo],
            ['nome_entidade', '=', $nomeEntidade]
        ]);
    }

    /**
     * Get estados by multiple codigos for a specific entity
     *
     * @param array $codigos Array of estado codes
     * @param string $nomeEntidade Entity name
     * @return array Array of Estado instances
     */
    public function getByCodigos(array $codigos, string $nomeEntidade): array
    {
        if (empty($codigos)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($codigos), '?'));
        $sql = "SELECT * FROM {$this->table} WHERE codigo IN ($placeholders) AND nome_entidade = ? ORDER BY codigo ASC";
        
        // Build types string: one 's' per codigo + one 's' for nome_entidade
        $types = str_repeat('s', count($codigos)) . 's';
        
        // Merge params: all codigos + nome_entidade
        $params = array_merge($codigos, [$nomeEntidade]);
        
        $rows = $this->transaction->fetchAll($sql, $types, ...$params);
        
        return array_map(fn($row) => $this->mapRowToModel($row), $rows);
    }

    /**
     * Get the initial estado for a specific entity
     *
     * @param string $nomeEntidade Entity name
     * @return Estado|null Initial estado or null
     */
    public function getInicial(string $nomeEntidade): ?Estado
    {
        return $this->getOne([
            ['nome_entidade', '=', $nomeEntidade],
            ['inicial', '=', 1]
        ]);
    }

    /**
     * Get all final estados for a specific entity
     *
     * @param string $nomeEntidade Entity name
     * @return array Array of final Estado instances
     */
    public function getFinais(string $nomeEntidade): array
    {
        return $this->get([
            ['nome_entidade', '=', $nomeEntidade],
            ['final', '=', 1]
        ], ['codigo' => 'ASC']);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---
}
