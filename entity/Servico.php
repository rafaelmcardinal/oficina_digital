<?php

include_once __DIR__.'/StateEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/TipoServico.php';
include_once __DIR__.'/CasoReparacao.php';
include_once __DIR__.'/../repository/TipoServicoRepository.php';
include_once __DIR__.'/../repository/CasoReparacaoRepository.php';

class Servico extends StateEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?int $id_caso_reparacao = null;
    protected ?string $descricao      = null;
    protected ?int $id_tipo           = null;
    protected ?string $id_ticket_diagx = null;
    protected ?float $preco           = null;
    protected ?float $desconto        = null;
    protected ?float $margem          = null;
    protected ?TipoServico $tipo      = null;
    protected ?CasoReparacao $caso_reparacao = null;

    // --- Public Static Methods ---
    public static function getButtons(): array {
        return [
            [
                'label' => '',
                'url' => fn($u) => './servico-delete?id=' . $u->id,
                'class' => 'btn btn-danger mdi mdi-close',
                'visible' => fn($u) => true,
            ],
            [
                'label' => '',
                'url' => fn($u) => './servico-update?id=' . $u->id,
                'class' => 'btn btn-primary mdi mdi-pencil',
                'visible' => fn($u) => true,
            ],
        ];
    }

    /**
     * Get buttons including transition buttons
     */
    public function getInstanceButtons(): array
    {
        $buttons = self::getButtons();
        $transitionButtons = $this->getTransitionButtons();
        return array_merge($buttons, $transitionButtons);
    }

    // --- Getters ---
    public function getIdCasoReparacao(): ?int { return $this->id_caso_reparacao; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getIdTipo(): ?int { return $this->id_tipo; }
    public function getIdTicketDiagx(): ?string { return $this->id_ticket_diagx; }
    public function getPreco(): ?float { return $this->preco; }
    public function getDesconto(): ?float { return $this->desconto; }
    public function getMargem(): ?float { return $this->margem; }

    /**
     * Resolve pricing for outsource services from the Diagxteam integration.
     * Returns null when the service is not outsource or when pricing cannot be resolved yet.
     */
    private function getOutsourcePricing(): ?array
    {
        if (!$this->isOutsource()) {
            return null;
        }

        $oCaso = $this->getCasoReparacao();
        if (!$oCaso || !$oCaso->getIdCasoDiagx() || !$this->id_ticket_diagx) {
            return null;
        }

        require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
        $diagxService = new DiagxteamIntegrationService();
        return $diagxService->calculateOutsourceServicoPrice($this, $oCaso);
    }

    // --- Cálculo de Preço ---

    /**
     * Passo 1: aplica o desconto ao preço base.
     * Usa os valores armazenados no objeto (correto para serviços internos;
     * para externos o preco guardado em BD é sempre 0).
     */
    public function calcularPrecoComDesconto(): float
    {
        return round(($this->preco ?? 0.0) * (1 - ($this->desconto ?? 0.0) / 100), 2);
    }

    /**
     * Passo 2: aplica a margem da oficina sobre um preço já com desconto.
     * Ex.: precoComDesconto=100, margem=10 → 110.
     */
    public function calcularPrecoComMargem(float $precoComDesconto): float
    {
        return round($precoComDesconto * (1 + ($this->margem ?? 0.0) / 100), 2);
    }

    /**
     * Passo 3 (combinado): preço final ao cliente dado um preço-com-desconto.
     * Equivalente a calcularPrecoComMargem(); separado para clareza semântica.
     */
    public function calcularPrecoFinal(float $precoComDesconto): float
    {
        return $this->calcularPrecoComMargem($precoComDesconto);
    }

    /**
     * Calcula o preço final para serviços internos (cadeia completa, valores armazenados).
     * Não aplica margem — a margem é exclusiva de serviços externos.
     * Para serviços externos use DiagxteamIntegrationService::calculateOutsourceServicoPrice().
     */
    public function calcularPrecoFinalInterno(): float
    {
        return $this->calcularPrecoComDesconto();
    }

    /** @deprecated Use calcularPrecoComDesconto() */
    public function getPrecoComDesconto(): ?float
    {
        $outsourcePricing = $this->getOutsourcePricing();
        if ($outsourcePricing !== null) {
            return (float)($outsourcePricing['preco_com_desconto'] ?? 0.0);
        }

        if ($this->preco === null || $this->desconto === null) {
            return null;
        }
        return $this->calcularPrecoComDesconto();
    }

    public function getPrecoFinal(): ?float
    {
        $outsourcePricing = $this->getOutsourcePricing();
        if ($outsourcePricing !== null) {
            return (float)($outsourcePricing['preco_final'] ?? 0.0);
        }

        if ($this->preco === null) {
            return null;
        }
        return $this->calcularPrecoFinalInterno();
    }
    
    public function getTipo(?TipoServicoRepository $repo = null): ?TipoServico
    {
        if ($this->tipo) {
            return $this->tipo;
        }

        if ($this->id_tipo) {
            if ($repo === null) {
                $repo = new TipoServicoRepository();
            }
            $this->tipo = $repo->getById($this->id_tipo);
        } else {
            return new TipoServico();
        }

        return $this->tipo;
    }

    public function getCasoReparacao(?CasoReparacaoRepository $repo = null): ?CasoReparacao
    {
        if ($this->caso_reparacao) {
            return $this->caso_reparacao;
        }

        if ($this->id_caso_reparacao) {
            if ($repo === null) {
                $repo = new CasoReparacaoRepository();
            }
            $this->caso_reparacao = $repo->getById($this->id_caso_reparacao);
        } else {
            return new CasoReparacao();
        }

        return $this->caso_reparacao;
    }

    public function isOutsource(): bool
    {
        return $this->getTipo()->isOutsource();
    }

    protected function getEntityName(): string
    {
        return 'Servico';
    }

    public function getDisplayName()
    {
        return $this->descricao;
    }

    // --- Setters ---
    public function setIdCasoReparacao(int $id_caso_reparacao): self { $this->id_caso_reparacao = $id_caso_reparacao; return $this; }
    public function setDescricao(string $descricao): self { $this->descricao = $descricao; return $this; }
    public function setIdTipo(int $id_tipo): self { $this->id_tipo = $id_tipo; return $this; }
    public function setIdTicketDiagx(?string $id_ticket_diagx): self { $this->id_ticket_diagx = $id_ticket_diagx; return $this; }
    public function setPreco(float $preco): self { $this->preco = $preco; return $this; }
    public function setDesconto(float $desconto): self { $this->desconto = $desconto; return $this; }
    public function setMargem(float $margem): self { $this->margem = $margem; return $this; }

    // --- Estado Transitions ---
    public function emCurso(?EstadoRepository $repo = null) {
        return $this->alterarEstado('EM_CURSO', $repo);
    }

    public function terminado(?EstadoRepository $repo = null) {
        // Aplicar mesma lógica de cancelamento
        if ($this->isOutsource()) {
            require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
            
            $oCaso = $this->getCasoReparacao();
            
            if ($oCaso && $oCaso->getIdCasoDiagx()) {
                $diagxService = new DiagxteamIntegrationService();
                if ($diagxService->hasCasoInitiated($oCaso->getIdCasoDiagx())) {
                    throw new Exception("servico.cannot_cancel_outsource_initiated");
                }
                // Caso existe mas ainda sem valores — fechar o caso diagxteam
                $diagxService->closeCasoDiagxteam($oCaso->getIdCasoDiagx());
            }
        }
        
        return $this->alterarEstado('TERMINADO', $repo);
    }

    public function cancelado(?EstadoRepository $repo = null) {
        // Validar se pode cancelar (se for outsource e caso foi iniciado, bloqueia)
        if ($this->isOutsource()) {
            require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
            
            $oCaso = $this->getCasoReparacao();
            
            if ($oCaso && $oCaso->getIdCasoDiagx()) {
                $diagxService = new DiagxteamIntegrationService();
                if ($diagxService->hasCasoInitiated($oCaso->getIdCasoDiagx())) {
                    throw new Exception("servico.cannot_cancel_outsource_initiated");
                }
                // Caso existe mas ainda sem valores — fechar o caso diagxteam
                $diagxService->closeCasoDiagxteam($oCaso->getIdCasoDiagx());
            }
        }
        
        return $this->alterarEstado('CANCELADO', $repo);
    }

    public function deletar() {
        // Validar se pode deletar (se for outsource e caso foi iniciado, bloqueia)
        if ($this->isOutsource()) {
            require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
            
            $oCaso = $this->getCasoReparacao();
            
            if ($oCaso && $oCaso->getIdCasoDiagx()) {
                $diagxService = new DiagxteamIntegrationService();
                if ($diagxService->hasCasoInitiated($oCaso->getIdCasoDiagx())) {
                    throw new Exception("servico.cannot_cancel_outsource_initiated");
                }
                // Caso existe mas ainda sem valores — fechar o caso diagxteam
                $diagxService->closeCasoDiagxteam($oCaso->getIdCasoDiagx());
            }
        }
    }

    // --- Renderable Methods ---
    public function getRenderableFields(): array {
        return array_merge(
            [
                'id_caso_reparacao' => ['label' => 'Caso Reparação', 'type' => 'hidden', 'show_in' => ['create', 'update']],
                'id_ticket_diagx' => ['label' => 'Ticket DXT', 'type' => 'hidden', 'show_in' => ['create', 'update']],
                'descricao' => ['label' => 'Descrição', 'type' => 'textarea', 'show_in' => ['create', 'update', 'view','delete']],
                'id_tipo' => ['label' => 'Tipo Serviço', 'type' => 'select', 'show_in' => ['create', 'update'], 'options' => TipoServico::getOptionsForAll()],
                'tipo' => ['label' => 'Tipo Serviço', 'type' => 'text', 'show_in' => [ 'view','delete']],
                'preco' => ['label' => 'Preço (€)', 'type' => 'number', 'show_in' => ['create', 'update', 'view', 'delete'], 'step' => '0.01', 'min' => '0'],
                'desconto' => ['label' => 'Desconto (%)', 'type' => 'number', 'show_in' => ['create', 'update', 'view', 'delete'], 'step' => '0.01', 'min' => '0', 'max' => '100'],
                'margem' => ['label' => 'Margem (%)', 'type' => 'number', 'show_in' => ['create', 'update', 'view', 'delete'], 'step' => '0.01', 'min' => '0', 'max' => '100', 'default' => '0'],
                'preco_final' => ['label' => 'Preço Final (€)', 'type' => 'text', 'show_in' => ['create', 'update', 'view', 'delete'], 'disabled' => true],
            ],
            $this->getEstadoRenderableFields()
        );
    }

    // --- Convert to Array ---
    public function toArray(): array
    {
        $outsourcePricing = $this->getOutsourcePricing();
        $precoComDesconto = $this->getPrecoComDesconto();
        $precoFinal = $this->getPrecoFinal();
        $preco = $this->preco;
        $desconto = $this->desconto;

        if ($outsourcePricing !== null) {
            $preco = $outsourcePricing['preco'];
            $desconto = $outsourcePricing['desconto'];
            $precoComDesconto = $outsourcePricing['preco_com_desconto'];
            $precoFinal = $outsourcePricing['preco_final'];
        }

        return array_merge(
            parent::baseToArray(),
            [
                'id_caso_reparacao' => $this->id_caso_reparacao,
                'descricao' => $this->descricao,
                'id_tipo' => $this->id_tipo,
                'id_ticket_diagx' => $this->id_ticket_diagx,
                'preco' => $preco,
                'desconto' => $desconto,
                'margem' => $this->margem ?? 0.0,
                'preco_com_desconto' => $precoComDesconto,
                'preco_final' => $precoFinal,
                'tipo' => $this->getTipo()->getDisplayName()
            ],
            $this->estadoToArray(),
            $this->prefixArray('tipo', $this->getTipo()->toArray())
        );
    }

    // --- Validation / Business Logic ---
    public function validate()
    {
        // Validate required fields
        if (empty($this->id_caso_reparacao)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "caso reparação"]];
        }
        if (empty($this->descricao)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "descrição"]];
        }
        if (empty($this->id_tipo)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "tipo serviço"]];
        }

        return true;
    }
}
