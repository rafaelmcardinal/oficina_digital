<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/User.php';
include_once __DIR__.'/../repository/VeiculoRepository.php';
include_once __DIR__.'/../repository/ClienteRepository.php';
include_once __DIR__.'/../policies/Auth.php';


class VeiculoCliente extends BaseEntity implements RenderableEntity
{

    // --- Properties ---
    protected ?string $id_veiculo = null;
    protected ?Veiculo $veiculo = null;
    protected ?string $id_cliente = null;
    protected ?Cliente $cliente = null;
    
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
    public function getIdVeiculo(): ?int { return $this->id_veiculo; }
    public function getVeiculo(?VeiculoRepository $repo = new VeiculoRepository()): ?Veiculo
    {
        if ($this->veiculo) {
            return $this->veiculo;
        }

        if ($this->id_veiculo) {
            $this->veiculo = $repo->getById($this->id_veiculo);
        }else{
            return new Veiculo();
        }

        return $this->veiculo;
    }
    public function getIdCliente(): ?int { return $this->id_cliente; }
    public function getCliente(?ClienteRepository $repo = new ClienteRepository()): ?Cliente
    {
        if ($this->cliente) {
            return $this->cliente;
        }

        if ($this->id_cliente) {
            $this->cliente = $repo->getById($this->id_cliente);
        }else{
            return new Cliente();
        }

        return $this->cliente;
    }
    
   public function getDisplayName()
   {
    return $this->getCliente()->getDisplayName() . " - " . $this->getVeiculo()->getDisplayName();
   }


    // --- Setters ---
    public function setIdCliente(int $id_cliente): self { $this->id_cliente = $id_cliente; return $this; }
    public function setIdVeiculo(string $id_veiculo): self { $this->id_veiculo = $id_veiculo; return $this; }

     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        $uid = Auth::userId();
        return array_merge(
            [
                'id' => ['label' => 'Cliente', 'hidden' => 'select', 'show_in' => ['update','delete']],
                'id_cliente' => ['label' => 'Cliente', 'type' => 'select', 'show_in' => ['create','update'], 'options' => Cliente::getOptionsForUser($uid)],
                'cliente-nome' => ['label' => 'Cliente', 'type' => 'select', 'show_in' => ['view','delete']],
            ],
            $this->prefixArray('veiculo', $this->getVeiculo()?->getRenderableFields())
        );
    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(parent::baseToArray(), [
            'id_cliente' => $this->id_cliente,
            'id_veiculo' => $this->id_veiculo
        ],$this->getCliente()?->toArrayPrefixed('cliente'),$this->getVeiculo()?->toArrayPrefixed('veiculo'));
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        //Validar campos obrigatórios
        if(empty($this->id_cliente)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "cliente"]];
        }
        if(empty($this->id_veiculo)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "id_veiculo"]];
        }
        if(empty($this->getCliente()) == null){
            return ["msg" => "veiculo.invalid_cliente", "params" => []];
        }
        if(empty($this->getVeiculo()) == null){
            return ["msg" => "form.invalid_veiculo", "params" => [] ];
        }
        return true;
    }
}