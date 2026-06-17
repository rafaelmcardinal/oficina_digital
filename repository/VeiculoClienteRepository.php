<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/VeiculoCliente.php';

class VeiculoClienteRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'od_veiculo_cliente';
    protected string $modelClass = VeiculoCliente::class;

   // --- Fetch ---
    public function getByUser($userId): array
    {
        return $this->get(
            filters: [
                        'AND' => [
                            ['od_clientes.user_id', '=', $userId]
                        ]
                    ],
            order: ['od_clientes.nome' => 'DESC'],
            joins: [
                ['type' => 'LEFT', 'table' => 'od_clientes', 'on' => "{$this->table}.id_cliente = od_clientes.id"]
            ]
        );
    }

    public function getByCliente($clienteId): array
    {
        return $this->get([
            ['id_cliente', '=', $clienteId]
        ], ['created_at' => 'DESC']);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}