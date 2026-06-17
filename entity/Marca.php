<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';

class Marca extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?string $marca = null;


    // --- Public Static Methods ---
    public static function getButtons(): array{
            return [
              
            ];
    }
     public static function getOptions(?MarcaRepository $repo = new MarcaRepository()) : array {
        $oMarcas = $repo->getAll();
        $options = array();
        foreach($oMarcas as $oMarca){
            $options[$oMarca->id] = $oMarca->marca;
        }

        return $options;

    }

     // --- Getters ---
    public function getMarca(): ?int { return $this->marca; }
  
    public function getDisplayName()
    {
     return $this->marca;
    }


    // --- Setters ---
    public function setMarca(int $marca): self { $this->marca = $marca; return $this; }
    
     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        return [
            'marca' => ['label' => 'Marca', 'type' => 'text', 'show_in' => ['view','delete']],
            'id' => ['label' => 'Marca', 'type' => 'select', 'show_in' => ['update','create'], 'options' => self::getOptions()]
            
        ];
    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(parent::baseToArray(), [
              'marca' => $this->marca,
                'id' => $this->id
        ]);
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        //Validar campos obrigatórios
        if(empty($this->marca)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "marca"]];
        }
        //TODO - Validar que ja nao existe

   
        return true;
    }
}