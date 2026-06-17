<?php

header('Content-Type: application/json');
ob_clean();

require_once  __DIR__ . '/../../../repository/ModeloRepository.php';
require_once  __DIR__ . '/../../../entity/Modelo.php';

$marca = $_GET['marca'] ?? null;

echo json_encode(
    Modelo::getOptions(new ModeloRepository(), $marca)
);