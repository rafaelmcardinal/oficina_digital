<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Servico.php';

class ServicoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_servicos';
    protected string $modelClass = Servico::class;

    // --- Fetch ---
    public function getByCasoReparacao($idCasoReparacao): array
    {
        return $this->get([
            ['id_caso_reparacao', '=', $idCasoReparacao]
        ], ['created_at' => 'DESC']);
    }

    public function getByTipo($idTipo): array
    {
        return $this->get([
            ['id_tipo', '=', $idTipo]
        ], ['created_at' => 'DESC']);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}
