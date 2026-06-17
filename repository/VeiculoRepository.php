<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Veiculo.php';

class VeiculoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'veiculos';
    protected string $modelClass = Veiculo::class;

    // --- Fetch ---
    // --- Create ---
    // --- Update ---
    // --- Delete ---

}