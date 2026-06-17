<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Modelo.php';

class ModeloRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'modelo';
    protected string $modelClass = Modelo::class;

    // --- Fetch ---
    // --- Create ---
    // --- Update ---
    // --- Delete ---

}