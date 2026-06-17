<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/Versao.php';

class VersaoRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'versao';
    protected string $modelClass = Versao::class;

    // --- Fetch ---
    // --- Create ---
    // --- Update ---
    // --- Delete ---

}