<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Cliente.php';

class ClienteRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_clientes';
    protected string $modelClass = Cliente::class;

   // --- Fetch ---
    public function getByUser($userId): array
    {
        return $this->get([
            ['user_id', '=', $userId]
        ], ['nome' => 'DESC']);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}