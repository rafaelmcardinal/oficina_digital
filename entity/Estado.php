<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/RenderableEntity.php';

class Estado extends BaseEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?string $codigo                 = null;
    protected ?string $descricao              = null;
    protected ?bool $final                    = false;
    protected ?bool $inicial                  = false;
    protected ?string $nome_entidade          = null;
    protected ?string $eventos                = null;
    protected ?string $proximos_estados       = null;
    protected ?string $cor                    = null;
    protected ?float $percentagem_conclusao   = 0.0;

    // --- Public Static Methods ---
    public static function getButtons(): array {
        return [];
    }

    // --- Getters ---
    public function getCodigo(): ?string { return $this->codigo; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getFinal(): ?bool { return $this->final; }
    public function getInicial(): ?bool { return $this->inicial; }
    public function getNomeEntidade(): ?string { return $this->nome_entidade; }
    public function getEventos(): ?string { return $this->eventos; }
    public function getProximosEstados(): ?string { return $this->proximos_estados; }
    public function getCor(): ?string { return $this->cor; }
    public function getPercentagemConclusao(): ?float { return $this->percentagem_conclusao; }

    /**
     * Get next estados as an array
     */
    public function getProximosEstadosArray(): array
    {
        if (empty($this->proximos_estados)) {
            return [];
        }
        return array_map('trim', explode(',', $this->proximos_estados));
    }

    /**
     * Get eventos as an array
     */
    public function getEventosArray(): array
    {
        if (empty($this->eventos)) {
            return [];
        }
        return array_map('trim', explode(',', $this->eventos));
    }

    public function getDisplayName(): string
    {
        return  $this->descricao;
    }

    /**
     * Render estado for table display with colored badge
     * @return string HTML badge with background color
     */
    public function renderForTable(): string
    {
        $cor = $this->cor ?: '#6c757d';
        $displayName = htmlspecialchars($this->getDisplayName(), ENT_QUOTES, 'UTF-8');
        $textColor = $this->getContrastColor($cor);
        
        return sprintf(
            '<span class="badge" style="background-color: %s; color: %s; padding: 0.5em 1em; font-size: 0.9em;">%s</span>',
            htmlspecialchars($cor, ENT_QUOTES, 'UTF-8'),
            $textColor,
            $displayName
        );
    }

    /**
     * Render estado for card display with progress bar
     * @return string HTML progress bar with color
     */
    public function renderForCard(): string
    {
        $cor = $this->cor ?: '#6c757d';
        $displayName = htmlspecialchars($this->getDisplayName(), ENT_QUOTES, 'UTF-8');
        $percentagem = $this->percentagem_conclusao ?? 0;
        
        return sprintf(
            '<div class="estado-card-container" style="max-width: 400px;">
                <div class="estado-label mb-1" style="font-weight: 500; font-size: 0.875rem;">%s</div>
                <div class="progress" style="height: 12px; border-radius: 0.25rem;">
                    <div class="progress-bar" role="progressbar" 
                         style="width: %s%%; background-color: %s; font-weight: 500; font-size: 0.7rem;" 
                         aria-valuenow="%s" aria-valuemin="0" aria-valuemax="100">
                        <span>%s%%</span>
                    </div>
                </div>
            </div>',
            $displayName,
            $percentagem,
            htmlspecialchars($cor, ENT_QUOTES, 'UTF-8'),
            $percentagem,
            $percentagem
        );
    }

    /**
     * Get contrast text color (black or white) based on background color
     * @param string $hexColor Background color in hex format
     * @return string '#000000' or '#ffffff'
     */
    private function getContrastColor(string $hexColor): string
    {
        $hexColor = ltrim($hexColor, '#');
        
        if (strlen($hexColor) === 3) {
            $r = hexdec(substr($hexColor, 0, 1) . substr($hexColor, 0, 1));
            $g = hexdec(substr($hexColor, 1, 1) . substr($hexColor, 1, 1));
            $b = hexdec(substr($hexColor, 2, 1) . substr($hexColor, 2, 1));
        } else {
            $r = hexdec(substr($hexColor, 0, 2));
            $g = hexdec(substr($hexColor, 2, 2));
            $b = hexdec(substr($hexColor, 4, 2));
        }
        
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        
        return $luminance > 0.5 ? '#000000' : '#ffffff';
    }

    // --- Setters ---
    public function setCodigo(string $codigo): self { $this->codigo = $codigo; return $this; }
    public function setDescricao(string $descricao): self { $this->descricao = $descricao; return $this; }
    public function setFinal(bool $final): self { $this->final = $final; return $this; }
    public function setInicial(bool $inicial): self { $this->inicial = $inicial; return $this; }
    public function setNomeEntidade(string $nome_entidade): self { $this->nome_entidade = $nome_entidade; return $this; }
    public function setEventos(?string $eventos): self { $this->eventos = $eventos; return $this; }
    public function setProximosEstados(?string $proximos_estados): self { $this->proximos_estados = $proximos_estados; return $this; }
    public function setCor(?string $cor): self { $this->cor = $cor; return $this; }
    public function setPercentagemConclusao(?float $percentagem_conclusao): self { $this->percentagem_conclusao = $percentagem_conclusao; return $this; }

    // --- Renderable Methods ---
    public function getRenderableFields(): array {
        return [
            'codigo' => ['label' => 'Código', 'type' => 'text', 'show_in' => ['create', 'update', 'view', 'delete']],
            'descricao' => ['label' => 'Descrição', 'type' => 'textarea', 'show_in' => ['create', 'update', 'view', 'delete']]
        ];
    }

    // --- Convert to Array ---
    public function toArray(): array
    {
        return array_merge(
            parent::baseToArray(),
            [
                'codigo' => $this->codigo,
                'descricao' => $this->descricao,
                'final' => $this->final,
                'inicial' => $this->inicial,
                'nome_entidade' => $this->nome_entidade,
                'eventos' => $this->eventos,
                'proximos_estados' => $this->proximos_estados,
                'cor' => $this->cor,
                'percentagem_conclusao' => $this->percentagem_conclusao
            ]
        );
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        // Validate required fields
        if (empty($this->codigo)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "código"]];
        }
        if (empty($this->descricao)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "descrição"]];
        }
        if (empty($this->nome_entidade)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "entidade"]];
        }

        return true;
    }
}
