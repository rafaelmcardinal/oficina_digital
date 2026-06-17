<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Marca.php';

class MarcaRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'marca';
    protected string $modelClass = Marca::class;

    // --- Fetch ---
    // --- Create ---
    // --- Update ---
    // --- Delete ---

}