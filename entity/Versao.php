<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/Modelo.php';
include_once __DIR__.'/../repository/ModeloRepository.php';

class Versao extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?int    $id_modelo  = null;
    protected ?string $versao     = null;
    protected ?Modelo $modelo     = null;

    // --- Public Static Methods ---
    public static function getButtons(): array{
            return [
              
            ];
    }

     // --- Getters ---
    public function getIdModelo(): ?int { return $this->id_modelo; }
    public function getModelo(?ModeloRepository $repo = new ModeloRepository()): ?Modelo
    {
        if ($this->modelo) {
            return $this->modelo;
        }

        if ($this->id_modelo) {
            $this->modelo = $repo->getById($this->id_modelo);
        }else{
            return new Modelo();
        }

        return $this->modelo;
    }
    public function getVersao(): ?string { return $this->versao; }
  
    public function getDisplayName()
    {
     return $this->getModelo()->getDisplayName();
    }


    // --- Setters ---
    public function setIdModelo(int $id_modelo): self { $this->id_modelo = $id_modelo; return $this; }
    public function setVersao(string $versao): self { $this->versao = $versao; return $this; }
    
     // --- Renderable Methods ---
    public function getRenderableFields(): array{
        return array_merge(
            $this->prefixArray('modelo', $this->getModelo()->getRenderableFields()),
            [
                 'id' => ['label' => 'Modelo', 'type' => 'hidden', 'show_in' => ['update']]

            ]
        );
    }
    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(
            parent::baseToArray(),
            [
                'id_modelo' => $this->id_modelo,
                'versao' => $this->versao
            ],
            $this->prefixArray('modelo', $this->getModelo()->toArray())
        );
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        //Validar campos obrigatórios
        if(empty($this->id_modelo)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "modelo"]];
        }
        if(empty($this->versao)){
            return ["msg" => "form.empty_specify", "params" => ["campos" => "versao"]];
        }
        //TODO - Validar que ja nao existe

   
        return true;
    }
}