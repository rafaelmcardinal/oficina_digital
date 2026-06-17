<?php

include_once __DIR__.'/BaseEntity.php';
include_once __DIR__.'/Estado.php';
include_once __DIR__.'/../repository/EstadoRepository.php';

/**
 * StateEntity
 * 
 * Abstract class for entities that have state management.
 * Provides common functionality for estado handling.
 */
abstract class StateEntity extends BaseEntity
{
    protected ?int $id_estado = null;
    protected ?Estado $estado = null;

    /**
     * Constructor - automatically sets initial estado if not provided
     */
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        
        // If no estado is set, initialize with the initial estado
        if (!$this->id_estado) {
            $this->setEstadoInicial();
        }
    }

    /**
     * Get the entity name for estado filtering
     * Must be implemented by child classes
     */
    abstract protected function getEntityName(): string;

    // --- Getters ---
    public function getIdEstado(): ?int 
    { 
        return $this->id_estado; 
    }

    public function getEstado(?EstadoRepository $repo = null): ?Estado
    {
        if ($this->estado) {
            return $this->estado;
        }

        if ($this->id_estado) {
            if ($repo === null) {
                $repo = new EstadoRepository();
            }
            $this->estado = $repo->getById($this->id_estado);
        }

        return $this->estado;
    }

    /**
     * Get available estados for this entity
     */
    public function getAvailableEstados(?EstadoRepository $repo = null): array
    {
        if ($repo === null) {
            $repo = new EstadoRepository();
        }
        
        return $repo->getByEntity($this->getEntityName());
    }

    /**
     * Get next possible estados based on current state
     */
    public function getNextEstados(?EstadoRepository $repo = null): array
    {
        $currentEstado = $this->getEstado($repo);
        
        if (!$currentEstado || !$currentEstado->getId()) {
            return [];
        }

        $proximosEstadosArray = $currentEstado->getProximosEstadosArray();
        
        if (empty($proximosEstadosArray)) {
            return [];
        }

        if ($repo === null) {
            $repo = new EstadoRepository();
        }

        return $repo->getByCodigos($proximosEstadosArray, $this->getEntityName());
    }

    /**
     * Check if current estado is final
     */
    public function isEstadoFinal(): bool
    {
        $estado = $this->getEstado();
        return $estado && $estado->getFinal();
    }

    /**
     * Check if current estado is inicial
     */
    public function isEstadoInicial(): bool
    {
        $estado = $this->getEstado();
        return $estado && $estado->getInicial();
    }

    /**
     * Check if can transition to a specific estado
     */
    public function canTransitionTo(string $codigoEstado): bool
    {
        $nextEstados = $this->getNextEstados();
        
        foreach ($nextEstados as $estado) {
            if ($estado->getCodigo() === $codigoEstado) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Change estado with validation
     * Returns true if successful, error array if failed
     */
    public function alterarEstado(string $codigoEstado, ?EstadoRepository $repo = null)
    {
        // If no current estado, allow setting any valid estado for this entity
        if (!$this->id_estado) {
            return $this->setEstadoByCodigo($codigoEstado, $repo);
        }

        // Validate if transition is allowed
        if (!$this->canTransitionTo($codigoEstado)) {
            return [
                "msg" => "estado.transition_not_allowed", 
                "params" => [
                    "estado_atual" => $this->getEstado()->getDisplayName(),
                    "estado_novo" => $codigoEstado
                ]
            ];
        }

        // Perform the transition
        $this->setEstadoByCodigo($codigoEstado, $repo);
        return true;
    }

    // --- Setters ---
    public function setIdEstado(int $id_estado): self 
    { 
        $this->id_estado = $id_estado; 
        return $this; 
    }

    /**
     * Set estado by codigo
     */
    public function setEstadoByCodigo(string $codigo, ?EstadoRepository $repo = null): self
    {
        if ($repo === null) {
            $repo = new EstadoRepository();
        }

        $estado = $repo->getByCodigo($codigo, $this->getEntityName());
        
        if ($estado) {
            $this->id_estado = $estado->getId();
            $this->estado = $estado;
        }

        return $this;
    }

    /**
     * Set the initial estado for this entity
     */
    public function setEstadoInicial(?EstadoRepository $repo = null): self
    {
        if ($repo === null) {
            $repo = new EstadoRepository();
        }

        $estadoInicial = $repo->getInicial($this->getEntityName());
        
        if ($estadoInicial) {
            $this->id_estado = $estadoInicial->getId();
            $this->estado = $estadoInicial;
        }

        return $this;
    }

    /**
     * Ensure that the entity has an estado set, if not, set the initial estado
     */
    public function ensureEstadoInicial(?EstadoRepository $repo = null): self
    {
        if (!$this->id_estado) {
            $this->setEstadoInicial($repo);
        }

        return $this;
    }

    /**
     * Get transition buttons for next available estados
     * Returns array of button configurations for state transitions
     * 
     * @return array Array of button configurations
     */
    public function getTransitionButtons(): array
    {
        $nextEstados = $this->getNextEstados();
        $buttons = [];
        
        // Get entity class name
        $entityClass = (new \ReflectionClass($this))->getShortName();
        
        foreach ($nextEstados as $estado) {
            $codigo = $estado->getCodigo();
            $label = $this->formatEstadoLabel($codigo);
            $cor = $estado->getCor() ?: '#0d6efd';
            
            // Build generic transition URL (redirects back automatically)
            $url = './transicao?entidade=' . $entityClass 
                 . '&id=' . $this->getId() 
                 . '&estado=' . $codigo;
            
            $buttons[] = [
                'label' => $label,
                'url' => $url,
                'class' => 'btn btn-sm',
                'style' => 'background-color: ' . $cor . '; color: ' . $this->getContrastColorFromHex($cor) . '; border-color: ' . $cor . ';',
                'estado_codigo' => $codigo,
                'onclick' => "return confirm('Tem a certeza que deseja alterar o estado para \"" . addslashes($label) . "\"?');"
            ];
        }
        
        return $buttons;
    }

    /**
     * Format estado codigo to display label
     * Converts EM_CURSO to "Em Curso"
     * 
     * @param string $codigo Estado code
     * @return string Formatted label
     */
    private function formatEstadoLabel(string $codigo): string
    {
        // Replace underscores with spaces
        $label = str_replace('_', ' ', $codigo);
        
        // Convert to title case (first letter of each word uppercase)
        $label = ucwords(strtolower($label));
        
        return $label;
    }

    /**
     * Get contrast color for text based on background color
     * 
     * @param string $hexColor Background color in hex format
     * @return string '#000000' or '#ffffff'
     */
    private function getContrastColorFromHex(string $hexColor): string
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

    /**
     * Add estado fields to renderable fields array
     */
    protected function getEstadoRenderableFields(): array
    {
        return [
            'estado' => ['label' => 'Estado', 'type' => 'estado', 'show_in' => ['view', 'delete']]
        ];
    }

    /**
     * Add estado to array representation
     */
    protected function estadoToArray(): array
    {
        $estado = $this->getEstado();
        
        return [
            'id_estado' => $this->id_estado,
            'estado' => $estado ? $estado->getDisplayName() : null,
            'estado_obj' => $estado, // Include the full estado object for rendering
        ];
    }
}
