<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/TipoServico.php';

class TipoServicoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_tipo_servico';
    protected string $modelClass = TipoServico::class;

    // --- Fetch ---
    public function getAll(): array
    {
        return $this->get([], ['nome' => 'ASC']);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}
