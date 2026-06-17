<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/User.php';
include_once __DIR__.'/Versao.php';

include_once __DIR__.'/../repository/VersaoRepository.php';

class Veiculo extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?int     $id_versao = null;
    protected ?string  $matricula = null;
    protected ?string  $vin = null;
    protected ?int     $ano = null;
    protected ?int     $id_user = null;
    protected ?User    $user = null;
    protected ?Versao  $versao = null;
    protected ?int     $validado = null;
    protected ?int     $id_pais = null;

    // --- Public Static Methods ---
    public static function getButtons(): array{
            return [
                [
                    'label' => '',
                    'url' => fn($u) => './veiculo-delete?id=' . $u->id,
                    'class' => 'btn btn-danger mdi mdi-close',
                    'visible' => fn($u) => true,
                ],
                 [
                    'label' => '',
                    'url' => fn($u) => './veiculo-update?id=' . $u->id,
                    'class' => 'btn btn-primary mdi mdi-pencil',
                    'visible' => fn($u) => true,
                ],
            ];
    }

     // --- Getters ---
    public function getIdVersao(): ?int { return $this->id_versao; }
    public function getVersao(?VersaoRepository $repo = new VersaoRepository()): ?Versao
    {
        if ($this->versao != null) {
            return $this->versao;
        }

        if ($this->id_versao) {
            $this->versao = $repo->getById($this->id_versao);
        }else{
            return new Versao();
        }

        return $this->versao;
    }
    public function getValidado(): bool { return !empty($this->validado); }
    public function getIdPais(): ?int { return $this->id_pais; }
    public function getMatricula(): ?string { return $this->matricula; }
    public function getVin(): ?string { return $this->vin; }
    public function getAno(): ?int { return $this->ano; }
    public function getIdUser(): ?int { return $this->id_user; }
    public function getUser(?UserRepository $repo = new UserRepository()): ?User
    {
        if ($this->user) {
            return $this->user;
        }

        if ($this->id_user) {
            $this->user = $repo->getById($this->id_user);
        }

        return $this->user;
    }
    public function getCasos(): array
    {
        if (!$this->id) {
            return [];
        }
        require_once __DIR__ . '/../repository/CasoReparacaoRepository.php';
        require_once __DIR__ . '/../database/DatabaseFactory.php';
        $db = DatabaseFactory::getTransaction();
        $repo = new CasoReparacaoRepository($db);
        return $repo->getByVeiculo($this->id);
    }
    
    public function getDisplayName()
    {
     return $this->getMatricula() . ' : ' . $this->getVersao()->getDisplayName();
    }


    // --- Setters ---
    public function setIdVersao(int $id_versao): self { $this->id_versao = $id_versao; return $this; }
    public function setIdPais(int $id_pais): self { $this->id_pais = $id_pais; return $this; }
    public function setMatricula(string $matricula): self { $this->matricula = $matricula; return $this; }
    public function setVin(string $vin): self { $this->vin = $vin; return $this; }
    public function setAno(int $ano): self { $this->ano = $ano; return $this; }
    
     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        return array_merge(
            [
                'matricula' => ['label' => 'Matrícula', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'vin' => ['label' => 'VIN', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'ano' => ['label' => 'Ano', 'type' => 'number', 'show_in' => ['view','create','update','delete']],
            ],
            $this->prefixArray('versao', $this->getVersao()->getRenderableFields())
        );
    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(
            parent::baseToArray(),
            [
                'id_versao' => $this->id_versao,
                'id_pais' => $this->id_pais,
                'matricula' => $this->matricula,
                'vin' => $this->vin,
                'ano' => $this->ano,
                'id_user' => $this->id_user,
            ],
            $this->prefixArray('versao', $this->getVersao()->toArray())
        );
    }

    // --- Validation / Business Logic ---
     /**
     * Validate vehicle fields.
     * Accepts optional VeiculoRepository to check uniqueness (useful in controllers/services).
     *
     * @param VeiculoRepository|null $repo
     * @return true|array  true on success, or ["msg"=>"key","params"=>[]] on validation error
     */
     public function validate(?VeiculoRepository $repo = null)
    {
        // Required fields
        if (empty($this->matricula) || empty($this->vin) || empty($this->ano) || empty($this->id_versao)) {
            $missing = [];
            if (empty($this->matricula)) $missing[] = 'matricula';
            if (empty($this->vin)) $missing[] = 'vin';
            if (empty($this->ano)) $missing[] = 'ano';
            if (empty($this->id_versao)) $missing[] = 'versao';
            return ["msg" => "form.empty_specify", "params" => ["campos" => implode(', ', $missing)]];
        }

        // Ano must be exactly 4 digits (e.g. 2023)
        $anoStr = (string)$this->ano;
        if (!preg_match('/^\d{4}$/', $anoStr)) {
            return ["msg" => "veiculo.invalid_ano", "params" => []];
        }

        // VIN length 17
        if (strlen($this->vin) !== 17) {
            return ["msg" => "veiculo.invalid_vin", "params" => []];
        }

        // --- Uniqueness checks (requires a repository) ---
        if ($repo === null) {
            $repo = new VeiculoRepository();
        }

        // Check matricula uniqueness
        try {
            $existingMat = $repo->getOne(['AND' => [['matricula', '=', $this->matricula]]]);
            if ($existingMat && $existingMat->getId() != $this->getId()) {
                return ["msg" => "veiculo.duplicate_matricula", "params" => ["matricula" => $this->matricula]];
            }

            // Check VIN uniqueness
            $existingVin = $repo->getOne(['AND' => [['vin', '=', $this->vin]]]);
            if ($existingVin && $existingVin->getId() != $this->getId()) {
                return ["msg" => "veiculo.duplicate_vin", "params" => ["vin" => $this->vin]];
            }
        } catch (Throwable $e) {
            // If repository fails for some reason, return generic server error message code
            error_log('Veiculo::validate repo error: ' . $e->getMessage());
            return ["msg" => "server.error", "params" => []];
        }

        return true;
    }
}