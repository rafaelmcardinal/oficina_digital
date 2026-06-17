<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/Marca.php';
include_once __DIR__.'/../repository/MarcaRepository.php';

class Modelo extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?int    $id_marca  = null;
    protected ?string $modelo    = null;
    protected ?Marca  $marca     = null;

    // --- Public Static Methods ---
    public static function getButtons(): array{
            return [
              
            ];
    }
     public static function getOptions(?ModeloRepository $repo = new ModeloRepository(),$idMarca = null) : array {
        $repo == null ? $repo = new ModeloRepository() : null;
        $oModelos = $repo->getAll();
        $options = array();
        foreach($oModelos as $oModelo){
            if($idMarca == null || $oModelo->getIdMarca() == $idMarca){
                $options[$oModelo->getId()] = $oModelo->getModelo();
            }
        }

        return $options;

    }
     // --- Getters ---
    public function getIdMarca(): ?int { return $this->id_marca; }
    public function getMarca(?MarcaRepository $repo = new MarcaRepository()): ?Marca
    {
        if ($this->marca) {
            return $this->marca;
        }

        if ($this->id_marca) {
            $this->marca = $repo->getById($this->id_marca);
        }else{
            return new Marca();
        }

        return $this->marca;
    }
    public function getModelo(): ?string { return $this->modelo; }
  
    public function getDisplayName()
    {
     return $this->modelo . " ". $this->getMarca()->getDisplayName();
    }


    // --- Setters ---
    public function setMarca(int $id_marca): self { $this->id_marca = $id_marca; return $this; }
    public function setModelo(string $modelo): self { $this->modelo = $modelo; return $this; }
    
     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        return array_merge(
            $this->prefixArray('marca', $this->getMarca()->getRenderableFields()),
            [
                'modelo' => ['label' => 'Modelo', 'type' => 'text', 'show_in' => ['view','delete']],
                 'id' => ['label' => 'Modelo', 'type' => 'select', 'show_in' => ['update','create'], 'options' => self::getOptions(null,$this->getIdMarca())]

            ]
        );
    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(
            parent::baseToArray(),
            [
                'id_marca' => $this->id_marca,
                'modelo' => $this->modelo
            ],
            $this->prefixArray('marca', $this->getMarca()->toArray())
        );
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        //Validar campos obrigatórios
        if(empty($this->id_marca)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "marca"]];
        }
        if(empty($this->modelo)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "modelo"]];
        }
        //TODO - Validar que ja nao existe

   
        return true;
    }
}