<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/../repository/TipoServicoRepository.php';

class TipoServico extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?string $nome        = null;
    protected ?string $descricao = null;
    protected ?bool $assistencia_dxt = null;
    protected ?int $id_stp_default = null;
    protected ?string $tipo_acao = null;

    // --- Public Static Methods ---
    public static function getButtons(): array {
        return [];
    }

    public static function getOptionsForAll(?TipoServicoRepository $repo = null) : array {
        if ($repo === null) {
            $repo = new TipoServicoRepository();
        }
        $oTipos = $repo->get();
        $options = array();
        foreach($oTipos as $oTipo){
            $options[$oTipo->id] = $oTipo->getDisplayName();
        }
        return $options;
    }

    // --- Getters ---
    public function getNome(): ?string { return $this->nome; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getAssistenciaDxt(): ?bool { return $this->assistencia_dxt; }

    public function isOutsource(): bool
    {
        return $this->assistencia_dxt === true;
    }
    public function getIdStpDefault(): ?int { return $this->id_stp_default; }
    public function getTipoAcao(): ?string { return $this->tipo_acao; }

    public function getDisplayName()
    {
        return $this->nome . " - " . ($this->descricao ?? '');
    }

    // --- Setters ---
    public function setNome(string $nome): self { $this->nome = $nome; return $this; }
    public function setAssistenciaDxt(bool $assistencia_dxt): self { $this->assistencia_dxt = $assistencia_dxt; return $this; }
    public function setDescricao(?string $descricao): self { $this->descricao = $descricao; return $this; }
    public function setIdStpDefault(?int $id_stp_default): self { $this->id_stp_default = $id_stp_default; return $this; }
    public function setTipoAcao(?string $tipo_acao): self { $this->tipo_acao = $tipo_acao; return $this; }

    // --- Renderable Methods ---
    public function getRenderableFields(): array {
        return [
            'nome' => ['label' => 'Nome', 'type' => 'text', 'show_in' => ['create', 'update']],
            'assistencia_dxt' => ['label' => 'Assistência DXT', 'type' => 'checkbox', 'show_in' => ['create', 'update']],
            'id_stp_default' => ['label' => 'ID STP Default', 'type' => 'number', 'show_in' => ['create', 'update']],
            'tipo_acao' => ['label' => 'Tipo de Ação', 'type' => 'text', 'show_in' => ['create', 'update']],
            'descricao' => ['label' => 'Descrição', 'type' => 'textarea', 'show_in' => ['create', 'update']]
        ];
    }

    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(
            parent::baseToArray(),
            [
                'assistencia_dxt' => $this->assistencia_dxt,
                'nome' => $this->nome,
                'descricao' => $this->descricao,
                'id_stp_default' => $this->id_stp_default,
                'tipo_acao' => $this->tipo_acao
            ]
        );
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        // Validate required fields
        if (empty($this->nome)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "nome"]];
        }

        return true;
    }
}
