<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/User.php';

include_once __DIR__.'/../repository/UserRepository.php';
include_once __DIR__.'/../repository/ClienteRepository.php';

class Cliente extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?string $nome = null;
    protected ?string $email = null;
    protected ?string $telemovel = null;
    protected ?string $nif = null;
    protected string $tipo_cliente = 'Particular';
    protected ?int $user_id = null;
    protected ?User $user = null;
    
    // --- Public Static Methods ---
    public static function getButtons(): array{
            return [
                [
                    'label' => '',
                    'url' => fn($u) => './cliente-detalhes?id=' . $u->id,
                    'class' => 'btn btn-info mdi mdi-eye',
                    'visible' => fn($u) => true,
                ],
                [
                    'label' => '',
                    'url' => fn($u) => './cliente-delete?id=' . $u->id,
                    'class' => 'btn btn-danger mdi mdi-close',
                    'visible' => fn($u) => true,
                ],
                 [
                    'label' => '',
                    'url' => fn($u) => './cliente-update?id=' . $u->id,
                    'class' => 'btn btn-primary mdi mdi-pencil',
                    'visible' => fn($u) => true,
                ],
            ];
    }

    public static function getOptionsForUser($uid,?ClienteRepository $repo = new ClienteRepository()) : array {
        $oClientes = $repo->getByUser($uid);
        $options = array();
        foreach($oClientes as $oCliente){
            $options[$oCliente->id] = $oCliente->nome;
        }

        return $options;

    }
     // --- Getters ---
    public function getNome(): ?string { return $this->nome; }
    public function getEmail(): ?string { return $this->email; }
    public function getTelemovel(): ?string { return $this->telemovel; }
    public function getNif(): ?string { return $this->nif; }
    public function getTipoCliente(): string { return $this->tipo_cliente; }
    public function getUserId(): ?int { return $this->user_id; }
    public function getUser(?UserRepository $repo = new UserRepository()): ?User
    {
        if ($this->user) {
            return $this->user;
        }

        if ($this->user_id) {
            $this->user = $repo->getByUid($this->user_id);
        }

        return $this->user;
    }
    
    public function getVeiculos(): array
    {
        if (!$this->id) {
            return [];
        }
        require_once __DIR__ . '/../repository/VeiculoClienteRepository.php';
        require_once __DIR__ . '/../database/DatabaseFactory.php';
        $db = DatabaseFactory::getTransaction();
        $repo = new VeiculoClienteRepository($db);
        return $repo->getByCliente($this->id);
    }
    
    public function getCasos(): array
    {
        $casos = [];
        $veiculos = $this->getVeiculos();
        
        foreach ($veiculos as $veiculoCliente) {
            $veiculo = $veiculoCliente->getVeiculo();
            $casosVeiculo = $veiculo->getCasos();
            $casos = array_merge($casos, $casosVeiculo);
        }
        
        return $casos;
    }
    
    public function getDisplayName(){
        return $this->nome;
    }

   


    // --- Setters ---
    public function setNome(int $nome): self { $this->nome = $nome; return $this; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }
    public function setTelemovel(string $telemovel): self { $this->telemovel = $telemovel; return $this; }
    public function setNif(?string $nif): self { $this->nif = $nif; return $this; }
    public function setTipoCliente(string $tipo_cliente): self { $this->tipo_cliente = $tipo_cliente; return $this; }

     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        return [
                'nome' => ['label' => 'Nome', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'email' => ['label' => 'Email', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'telemovel' => ['label' => 'Telemóvel', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'nif' => ['label' => 'NIF', 'type' => 'text', 'show_in' => ['view','create','update','delete']],
                'tipo_cliente' => [
                    'label' => 'Tipo de Cliente',
                    'type' => 'select',
                    'options' => ['Particular' => 'Particular', 'Empresa' => 'Empresa'],
                    'show_in' => ['view','create','update','delete'],
                ],
        ];

    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(parent::baseToArray(), [
            'nome' => $this->nome,
            'email' => $this->email,
            'telemovel' => $this->telemovel,
            'nif' => $this->nif,
            'tipo_cliente' => $this->tipo_cliente,
            'user_id' => $this->user_id,
        ]);
    }

    // --- Validation / Business Logic ---
    public function validate(?ClienteRepository $repo = new ClienteRepository())
    {
        //Validar campos obrigatórios
        if(empty($this->nome)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "nome"]];
        }
        if ( empty($this->email) && empty($this->telemovel)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "email ou telemóvel"]];
        }
        if(empty($this->user_id)){
            return ["msg" => "cliente.error", "params" => []];
        }
        //Validar Email
        if(!empty($this->email)){
            if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
                return ["msg" => "cliente.email_invalid", "params" => []];
            }
            $clienteEmail = $repo->getOne([
                ['email', '=', $this->email],
                ['user_id', '=', $this->user_id],
            ]);
            if ($clienteEmail && $clienteEmail->getId() != $this->id) {
                return ["msg" => "cliente.email_duplicate", "params" => []];
            } 
        }
        //Validar telemovel
        if(!empty($this->email)){

            $clienteTelemovel = $repo->getOne([
                ['telemovel', '=', $this->telemovel],
                ['user_id', '=', $this->user_id],
            ]);
            if ($clienteTelemovel && $clienteTelemovel->getId() != $this->id) {
                return ["msg" => "cliente.telemovel_duplicate", "params" => []];
            } 
        }

        return true;
    }
}