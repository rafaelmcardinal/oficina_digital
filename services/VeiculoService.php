<?php
// c:\xampp\htdocs\od\services\VeiculoService.php

require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../repository/MarcaRepository.php';
require_once __DIR__ . '/../repository/ModeloRepository.php';
require_once __DIR__ . '/../repository/VersaoRepository.php';
require_once __DIR__ . '/../repository/VeiculoRepository.php';
require_once __DIR__ . '/../repository/VeiculoClienteRepository.php';

require_once __DIR__ . '/../entity/Marca.php';
require_once __DIR__ . '/../entity/Modelo.php';
require_once __DIR__ . '/../entity/Versao.php';
require_once __DIR__ . '/../entity/Veiculo.php';
require_once __DIR__ . '/../entity/VeiculoCliente.php';

class VeiculoService
{
    private const NOTIFICACAO_SUBTYPE_VALIDAR_VEICULO = 'NotificacaoValidarVeiculos';

    private DBTransaction $tx;
    private MarcaRepository $marcaRepo;
    private ModeloRepository $modeloRepo;
    private VersaoRepository $versaoRepo;
    private VeiculoRepository $veiculoRepo;
    private VeiculoClienteRepository $assRepo;

    public function __construct(?DBTransaction $tx = null)
    {
        $this->tx = $tx ?? DatabaseFactory::getTransaction();
        $this->marcaRepo = new MarcaRepository($this->tx);
        $this->modeloRepo = new ModeloRepository($this->tx);
        $this->versaoRepo = new VersaoRepository($this->tx);
        $this->veiculoRepo = new VeiculoRepository($this->tx);
        $this->assRepo = new VeiculoClienteRepository($this->tx);
    }

    /**
     * Creates or updates a vehicle (upsert).
     * 
     * Presence of 'id' in input determines mode:
     * - With 'id': UPDATE mode
     * - Without 'id': CREATE mode
     * 
     * For CREATE: $input must contain:
     *  - cliente_id (required)
     *  - id_marca (required)
     *  - id_modelo (required)
     *  - matricula (required)
     *  - vin (required)
     *  - ano (required)
     *  - user_id (optional)
     *
     * For UPDATE: $input must contain:
     *  - id (required, vehicle ID)
     *  - id_versao (optional)
     *  - matricula (optional)
     *  - vin (optional)
     *  - ano (optional)
     *
     * Returns vehicle ID (int) on success.
     * Throws DomainException with a message code (or JSON payload) on error.
     */
    private function upsert(array $input): int
    {
        try {
            if (isset($input['vin']) && is_string($input['vin'])) {
                $input['vin'] = strtoupper(trim($input['vin']));
            }
            if (isset($input['matricula']) && is_string($input['matricula'])) {
                $input['matricula'] = strtoupper(trim($input['matricula']));
            }

            $oVeiculo = null;
            $oVeiculoCliente = null;
            $existingVehicleByVin = null;
            $existingVehicleByMatricula = null;
            $idVeiculo = null;
            $isUpdate = !empty($input['id']);
                    error_log('VeiculoService::upsert input: ' . json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // --- CREATE MODE: if vehicle exists by VIN or matrícula, only associate to client and return ---
            if (!$isUpdate) {
                if (empty($input['cliente_id'])) {
                    throw new DomainException(json_encode(["msg" => "form.empty_specify", "params" => ["campos" => "cliente"]]));
                }

                if (!empty($input['vin'])) {
                    $existingVehicleByVin = $this->veiculoRepo->getOne([
                        'AND' => [
                            ['vin', '=', $input['vin']]
                        ]
                    ]);
                }

                if (!empty($input['matricula'])) {
                    $existingVehicleByMatricula = $this->veiculoRepo->getOne([
                        'AND' => [
                            ['matricula', '=', $input['matricula']]
                        ]
                    ]);
                }

                $existingVehicleForReuse = $existingVehicleByVin ?? $existingVehicleByMatricula;

                if ($existingVehicleForReuse) {
                    $idVeiculo = (int)$existingVehicleForReuse->getId();

                    $existingAssoc = $this->assRepo->getOne([
                        'AND' => [
                            ['id_cliente', '=', (int)$input['cliente_id']],
                            ['id_veiculo', '=', (int)$idVeiculo]
                        ]
                    ]);

                    if (!$existingAssoc) {
                        $assoc = new VeiculoCliente([
                            'id_cliente' => (int)$input['cliente_id'],
                            'id_veiculo' => (int)$idVeiculo
                        ]);
                        $idAssoc = $this->assRepo->add($assoc);
                        if (empty($idAssoc)) {
                            throw new DomainException('veiculo.create_error');
                        }
                    }

                    if (method_exists($this->tx, 'commitOrRollback')) {
                        $this->tx->commitOrRollback();
                    }

                    return (int)$idVeiculo;
                }
            }

            if ($isUpdate) {
                // --- UPDATE MODE ---
                $oVeiculoCliente = $this->assRepo->getById((int)$input['id']);
                if (!$oVeiculoCliente) {
                    throw new DomainException('veiculo.not_found');
                }
                $idVeiculo = $oVeiculoCliente->getIdVeiculo();

                // Update fields if provided
                if (empty($input['id_versao'])) {
                    throw new DomainException(json_encode(["msg" => "form.empty_specify", "params" => ["campos" => "versao"]]));
                }       
                
            } 
                if (empty($input['cliente_id'])) {
                    throw new DomainException(json_encode(["msg" => "form.empty_specify", "params" => ["campos" => "cliente"]]));
                }
                if (empty($input['id_marca']) || !is_numeric($input['id_marca'])) {
                    throw new DomainException(json_encode(["msg" => "form.empty_specify", "params" => ["campos" => "marca"]]));
                }
                if (empty($input['id_modelo']) || !is_numeric($input['id_modelo'])) {
                    throw new DomainException(json_encode(["msg" => "form.empty_specify", "params" => ["campos" => "modelo"]]));
                }


               // --- Validate Marca exists ---
                $marca = $this->marcaRepo->getById((int)$input['id_marca']);
                if (!$marca) {
                    throw new DomainException(json_encode(["msg" => "form.invalid_value", "params" => ["campo" => "marca"]]));
                }
                $idMarca = $marca->getId();

                // --- Validate Modelo exists and belongs to Marca ---
                $modelo = $this->modeloRepo->getById((int)$input['id_modelo']);
                if (!$modelo || $modelo->getIdMarca() != $idMarca) {
                    throw new DomainException(json_encode(["msg" => "form.invalid_value", "params" => ["campo" => "modelo"]]));
                }
                $idModelo = $modelo->getId();

                // --- Get or create Versao for this Modelo ---
                $versao = $this->versaoRepo->getOne(['AND' => [['id_modelo', '=', $idModelo], ['versao', '=', '']]]);
                if ($versao) {
                    $idVersao = $versao->getId();
                } else {
                    $versaoEntity = new Versao(['id_modelo' => $idModelo, 'versao' => '']);
                    $idVersao = $this->versaoRepo->add($versaoEntity);
                    if (empty($idVersao)) {
                        throw new DomainException('veiculo.create_error');
                    }
                    $versao = $versaoEntity;
                }

                // --- Create Veiculo entity ---
                $idPais = $input['id_pais'] ?? null;
                if ($idPais === null) {
                    $idPais = $isUpdate
                        ? ($oVeiculoCliente?->getVeiculo()?->getIdPais() ?? 1)
                        : 1;
                }

                $oVeiculo = new Veiculo([
                    'id' => $oVeiculoCliente?->getIdVeiculo() ?? null,
                    'id_versao' => $idVersao,
                    'matricula' => $input['matricula'] ?? '',
                    'vin' => $input['vin'] ?? '',
                    'ano' => $input['ano'] ?? null,
                    'id_user' => $input['user_id'] ?? null,
                    'id_pais' => (int)$idPais,
                ]);
                                error_log('VeiculoService::upsert UPDATE: ' . json_encode($oVeiculo->getId(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                                error_log('VeiculoService::upsert UPDATE: ' . json_encode($oVeiculo->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // --- Validate entity ---
            $validation = $oVeiculo->validate($this->veiculoRepo);
            if ($validation !== true) {
                throw new DomainException(json_encode($validation));
            }

            // --- Persist Veiculo (common for both create and update) ---
            if ($isUpdate) {
                $success = $this->veiculoRepo->edit($oVeiculo);
                if (!$success) {
                    throw new DomainException('veiculo.update_error');
                }
                 $assoc = new VeiculoCliente([
                     'id'        =>  $input['id'] ?? null,
                    'id_cliente' => (int)$input['cliente_id'],
                    'id_veiculo' => (int)$idVeiculo
                ]);
                $idAssoc = $this->assRepo->edit($assoc);
                if (empty($idAssoc)) {
                    throw new DomainException('veiculo.update_error');
                }
            } else {
                $idVeiculo = $this->veiculoRepo->add($oVeiculo);
                if (empty($idVeiculo)) {
                    throw new DomainException('veiculo.create_error');
                }

                if (!$this->createAdminVehicleValidationAlert((int)$idVeiculo, $marca, $modelo, $versao, (string)($input['matricula'] ?? ''))) {
                    throw new DomainException('veiculo.create_error');
                }

                // --- Create VeiculoCliente association (create only) ---
                $existingAssoc = $this->assRepo->getOne([
                    'AND' => [
                        ['id_cliente', '=', (int)$input['cliente_id']],
                        ['id_veiculo', '=', (int)$idVeiculo]
                    ]
                ]);

                if (!$existingAssoc) {
                    $assoc = new VeiculoCliente([
                        'id_cliente' => (int)$input['cliente_id'],
                        'id_veiculo' => (int)$idVeiculo
                    ]);
                    $idAssoc = $this->assRepo->add($assoc);
                    if (empty($idAssoc)) {
                        throw new DomainException('veiculo.create_error');
                    }
                }
            }

            // Finalize transaction
            if (method_exists($this->tx, 'commitOrRollback')) {
                $this->tx->commitOrRollback();
            }

            return (int)$idVeiculo;

        } catch (DomainException $d) {
            $this->rollbackTransaction();
            throw $d;
        } catch (Throwable $e) {
            $this->rollbackTransaction();
            error_log('VeiculoService::upsert error: ' . $e->getMessage());
            throw new DomainException('server.error');
        }
    }

    /**
     * Helper method to safely rollback transaction.
     */
    private function rollbackTransaction(): void
    {
        if (method_exists($this->tx, 'commitOrRollback')) {
            try {
                $this->tx->commitOrRollback();
            } catch (Throwable $_) {
            }
        }
    }

    private function createAdminVehicleValidationAlert(int $idVeiculo, Marca $marca, Modelo $modelo, Versao $versao, string $matricula): bool
    {
        $marcaNome = trim((string)($marca->getDisplayName() ?? ''));
        $modeloNome = trim((string)($modelo->getModelo() ?? ''));
        $versaoNome = trim((string)($versao->getVersao() ?? ''));
        $vehicleLabel = trim(implode(' ', array_filter([$marcaNome, $modeloNome, $versaoNome])));

        $descricao = 'Veículo ' . ($vehicleLabel !== '' ? $vehicleLabel . ' ' : '') . 'com matrícula ' . $matricula . ' necessita de ser validado';

        $conn = $this->tx->getConnection();
        $sql = 'INSERT INTO notificacao (subtype, identificador, descricao) VALUES (?, ?, ?)';
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log('VeiculoService::createAdminVehicleValidationAlert prepare error: ' . $conn->error);
            return false;
        }

        $subtype = self::NOTIFICACAO_SUBTYPE_VALIDAR_VEICULO;
        $identificador = (string)$idVeiculo;
        $stmt->bind_param('sss', $subtype, $identificador, $descricao);

        $ok = $stmt->execute();
        if (!$ok) {
            error_log('VeiculoService::createAdminVehicleValidationAlert execute error: ' . $stmt->error);
        }

        $stmt->close();
        return $ok;
    }

    /**
     * Creates a new vehicle.
     * 
     * $input must contain:
     *  - cliente_id (required)
     *  - id_marca (required)
     *  - id_modelo (required)
     *  - matricula (required)
     *  - vin (required)
     *  - ano (required)
     *  - user_id (optional)
     *
     * Returns created vehicle ID on success.
     */
    public function createVehicle(array $input): int
    {
        return $this->upsert($input);
    }

    /**
     * Updates an existing vehicle.
     * 
     * $input must contain:
     *  - id (required, vehicle ID)
     *  - id_versao (optional)
     *  - matricula (optional)
     *  - vin (optional)
     *  - ano (optional)
     *
     * Returns vehicle ID on success.
     */
    public function updateVehicle(array $input): int
    {
        return $this->upsert($input);
    }
}