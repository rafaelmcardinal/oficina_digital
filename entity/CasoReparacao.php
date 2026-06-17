<?php

include_once __DIR__.'/StateEntity.php';
include_once __DIR__.'/RenderableEntity.php';
include_once __DIR__.'/Veiculo.php';
include_once __DIR__.'/Cliente.php';
include_once __DIR__.'/../repository/VeiculoRepository.php';
include_once __DIR__.'/../repository/ClienteRepository.php';
include_once __DIR__.'/../repository/VeiculoClienteRepository.php';
include_once __DIR__.'/../repository/ServicoRepository.php';
include_once __DIR__.'/../repository/CasoReparacaoRepository.php';

class CasoReparacao extends StateEntity implements RenderableEntity
{
    // --- Properties ---
    protected ?int $id_veiculo = null;
    protected ?int $id_cliente = null;
    protected ?string $descricao       = null;
    protected ?string $data_fecho = null;
    protected ?int $id_caso_diagx = null;
    protected ?Veiculo $veiculo = null;
    protected ?Cliente $cliente = null;

    // --- Public Static Methods ---
    public static function getButtons(): array {
        return [
            [
                'label' => '',
                'url' => fn($u) => './caso-delete?id=' . $u->id,
                'class' => 'btn btn-danger mdi mdi-close',
                'visible' => fn($u) => !$u->hasOutsourceServico(),
            ],
            [
                'label' => '',
                'url' => fn($u) => './caso-update?id=' . $u->id,
                'class' => 'btn btn-primary mdi mdi-pencil',
                'visible' => fn($u) => true,
            ],
            [
                'label' => '',
                'url' => fn($u) => './caso/pdf?id=' . $u->id,
                'class' => 'btn btn-warning mdi mdi-file-download',
                'visible' => fn($u) => $u->getEstado() && $u->getEstado()->getCodigo() === 'TERMINADO',
                'target' => '_blank',
            ],
            [
                'label' => '',
                'url' => fn($u) => './caso-detalhes?id=' . $u->id,
                'class' => 'btn btn-info mdi mdi-eye',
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
    public function getIdVeiculo(): ?int { return $this->id_veiculo; }
    public function getIdCliente(): ?int { return $this->id_cliente; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getDataFecho(): ?string { return $this->data_fecho; }
    public function getIdCasoDiagx(): ?int { return $this->id_caso_diagx; }
    
    public function getVeiculo(?VeiculoRepository $repo = null): ?Veiculo
    {
        if ($this->veiculo) {
            return $this->veiculo;
        }

        if ($this->id_veiculo) {
            if ($repo === null) {
                $repo = new VeiculoRepository();
            }
            $this->veiculo = $repo->getById($this->id_veiculo);
        } else {
            return new Veiculo();
        }

        return $this->veiculo;
    }

    public function getCliente(?ClienteRepository $repo = null): ?Cliente
    {
        if ($this->cliente) {
            return $this->cliente;
        }

        if ($this->id_cliente) {
            if ($repo === null) {
                $repo = new ClienteRepository();
            }
            $this->cliente = $repo->getById($this->id_cliente);
        }

        return $this->cliente;
    }

    public function hasOutsourceServico(): bool
    {
        require_once __DIR__ . '/../repository/ServicoRepository.php';
        $repo = new ServicoRepository();
        $servicos = $repo->getByCasoReparacao($this->id);
        foreach ($servicos as $servico) {
            if ($servico->isOutsource()) {
                return true;
            }
        }
        return false;
    }

    // --- Cálculo de Valor ---

    /**
     * Carrega todos os serviços do caso de reparação.
     * Aceita um repositório opcional para reutilização de transação.
     *
     * @return Servico[]
     */
    public function getServicos(?ServicoRepository $repo = null): array
    {
        if ($repo === null) {
            $repo = new ServicoRepository();
        }
        return $repo->getByCasoReparacao($this->id);
    }

    /**
     * Soma o preço final de todos os serviços internos do caso.
     * Usa os valores armazenados em BD (preco, desconto, margem=0 para internos).
     *
     * @param Servico[] $servicos
     */
    public function calcularValorServicosInternos(array $servicos): float
    {
        $total = 0.0;
        foreach ($servicos as $servico) {
            if (!$servico->isOutsource()) {
                $total += (float)($servico->getPrecoFinal() ?? 0.0);
            }
        }
        return round($total, 2);
    }

    /**
     * Soma o preço final de todos os serviços externos do caso.
     * Para obter valores reais os serviços devem ter sido enriquecidos com
     * os preços do diagxteam (via DiagxteamIntegrationService) antes de chamar
     * este método; caso contrário retorna 0 (preco em BD é sempre 0 para externos).
     *
     * @param Servico[] $servicos
     */
    public function calcularValorServicosExternos(array $servicos): float
    {
        $total = 0.0;
        foreach ($servicos as $servico) {
            if ($servico->isOutsource()) {
                $total += (float)($servico->getPrecoFinal() ?? 0.0);
            }
        }
        return round($total, 2);
    }

    /**
     * Valor total do caso (internos + externos).
     *
     * @param Servico[] $servicos
     */
    public function calcularValorTotal(array $servicos): float
    {
        $total = 0.0;

        foreach ($servicos as $servico) {
            $total += (float)($servico->getPrecoFinal() ?? 0.0);
        }

        return round($total, 2);
    }

    protected function getEntityName(): string
    {
        return 'CasoReparacao';
    }

    public function getDisplayName()
    {
        return $this->descricao;
    }

    // --- Setters ---
    public function setIdVeiculo(int $id_veiculo): self { $this->id_veiculo = $id_veiculo; return $this; }
    public function setIdCliente(int $id_cliente): self { $this->id_cliente = $id_cliente; return $this; }
    public function setDescricao(string $descricao): self { $this->descricao = $descricao; return $this; }
    public function setDataFecho(?string $data_fecho): self { $this->data_fecho = $data_fecho; return $this; }
    public function setIdCasoDiagx(?int $id_caso_diagx): self { $this->id_caso_diagx = $id_caso_diagx; return $this; }

    // --- Estado Transitions ---
    public function recebido(?EstadoRepository $repo = null) {
        return $this->alterarEstado('RECEBIDO', $repo);
    }

    public function emCurso(?EstadoRepository $repo = null) {
        return $this->alterarEstado('EM_CURSO', $repo);
    }

    public function suspenso(?EstadoRepository $repo = null) {
        return $this->alterarEstado('SUSPENSO', $repo);
    }

    public function terminado(?EstadoRepository $repo = null) {
        // Aplicar mesma lógica de cancelamento
        $repoServico = new ServicoRepository();
        $servicos = $repoServico->getByCasoReparacao($this->id);

        // Validar que todos os serviços estão em estado terminal
        foreach ($servicos as $servico) {
            if (!$servico->isEstadoFinal()) {
                throw new Exception('caso.cannot_terminal_with_pending_services');
            }
        }
        
        require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
        $diagxService = new DiagxteamIntegrationService();

        foreach ($servicos as $servico) {
            // Verificar se é outsource e não está em estado terminal
            if ($servico->isOutsource() && !$servico->isEstadoFinal()) {
                // Verificar se o caso de reparacao tem um caso diagxteam iniciado
                if ($this->id_caso_diagx) {
                    if ($diagxService->hasCasoInitiated($this->id_caso_diagx)) {
                        throw new Exception("caso.cannot_cancel_with_pending_outsource");
                    }
                }
            }
        }

        // Se existe caso diagxteam mas ainda sem valores, fechar o caso
        if ($this->id_caso_diagx && !$diagxService->hasCasoInitiated($this->id_caso_diagx)) {
            $diagxService->closeCasoDiagxteam($this->id_caso_diagx);
        }
        
        return $this->alterarEstado('TERMINADO', $repo);
    }

    public function cancelado(?EstadoRepository $repo = null) {
        // Validar se pode cancelar (se houver serviço outsource em estado não terminal com caso pendente, bloqueia)
        $repoServico = new ServicoRepository();
        $servicos = $repoServico->getByCasoReparacao($this->id);

        // Validar que todos os serviços estão em estado terminal
        foreach ($servicos as $servico) {
            if (!$servico->isEstadoFinal()) {
                throw new Exception('caso.cannot_terminal_with_pending_services');
            }
        }
        
        require_once __DIR__ . '/../services/DiagxteamIntegrationService.php';
        $diagxService = new DiagxteamIntegrationService();

        foreach ($servicos as $servico) {
            // Verificar se é outsource e não está em estado terminal
            if ($servico->isOutsource() && !$servico->isEstadoFinal()) {
                // Verificar se o caso de reparacao tem um caso diagxteam iniciado
                if ($this->id_caso_diagx) {
                    if ($diagxService->hasCasoInitiated($this->id_caso_diagx)) {
                        throw new Exception("caso.cannot_cancel_with_pending_outsource");
                    }
                }
            }
        }

        // Se existe caso diagxteam mas ainda sem valores, fechar o caso
        if ($this->id_caso_diagx && !$diagxService->hasCasoInitiated($this->id_caso_diagx)) {
            $diagxService->closeCasoDiagxteam($this->id_caso_diagx);
        }
        
        return $this->alterarEstado('CANCELADO', $repo);
    }

    // --- Renderable Methods ---
    public function getCardBanner(): array
    {
        $veiculo = $this->getVeiculo();
        return [
            'image'    => './view/assets/img/nissan.jpg',
            'title'    => $veiculo ? ($veiculo->getMatricula() ?? 'N/A') : 'N/A',
            'subtitle' => $veiculo ? $veiculo->getVersao()->getDisplayName() : 'N/A',
            'estado'   => $this->getEstado(),
        ];
    }

    public function getRenderableFields(): array {
        return array_merge(
            [
                'veiculo' => ['label' => 'Veículo', 'type' => 'text', 'show_in' => ['list', 'delete']],
                'cliente' => ['label' => 'Cliente', 'type' => 'text', 'show_in' => ['view', 'delete']],
                'descricao' => ['label' => 'Descrição', 'type' => 'textarea', 'show_in' => ['create', 'update', 'view', 'delete']],
                'data_fecho' => ['label' => 'Data de Fecho', 'type' => 'text', 'show_in' => ['view', 'delete'], 'hide_if_empty' => true],
                'valor_total' => ['label' => 'Valor Total (€)', 'type' => 'text', 'show_in' => ['list', 'view']],
                'id_veiculo' => ['label' => 'Veículo', 'type' => 'select', 'show_in' => ['create', 'update']],
                'id_cliente' => ['label' => 'Cliente', 'type' => 'hidden', 'show_in' => ['create', 'update']],
                'id' => ['label' => 'Id', 'type' => 'hidden', 'show_in' => ['update','delete']]
            ],
            $this->getEstadoRenderableFields()
        );
       
    }

    // --- Convert to Array ---
    public function toArray(): array
    {
        $veiculo = $this->getVeiculo();
        $cliente = $this->getCliente();
        $servicos = $this->getServicos();
        $valorTotal = $this->calcularValorTotal($servicos);
        
        return array_merge(
            parent::baseToArray(),
            [
                'id_veiculo' => $this->id_veiculo,
                'id_cliente' => $this->id_cliente,
                'veiculo' => $veiculo->getDisplayName(),
                'cliente' => $cliente ? $cliente->getDisplayName() : 'N/A',
                'descricao' => $this->descricao,
                'data_fecho' => $this->data_fecho,
                'id_caso_diagx' => $this->id_caso_diagx,
                'valor_total' => number_format($valorTotal, 2, '.', '') . ' €',
            ],
            $this->estadoToArray()
        );
    }

    // --- Validation / Business Logic ---
    public function validate(
        ?VeiculoClienteRepository $veiculoClienteRepo = null,
        ?CasoReparacaoRepository $casoReparacaoRepo = null
    )
    {
        // Validate required fields
        if (empty($this->id_veiculo)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "veículo"]];
        }
        if (empty($this->id_cliente)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "cliente"]];
        }
        if (empty($this->descricao)) {
            return ["msg" => "form.empty_specify", "params" => ["campos" => "descrição"]];
        }

        if ($veiculoClienteRepo === null) {
            $veiculoClienteRepo = new VeiculoClienteRepository();
        }

        $assoc = $veiculoClienteRepo->getOne([
            'AND' => [
                ['id_cliente', '=', (int)$this->id_cliente],
                ['id_veiculo', '=', (int)$this->id_veiculo],
            ],
        ]);

        if (!$assoc) {
            return ["msg" => "caso.invalid_cliente_veiculo_association", "params" => []];
        }

        if ($casoReparacaoRepo === null) {
            $casoReparacaoRepo = new CasoReparacaoRepository();
        }

        $excludeCasoId = $this->getId() ? (int)$this->getId() : null;
        if ($casoReparacaoRepo->existsActiveByVeiculo((int)$this->id_veiculo, $excludeCasoId)) {
            return ["msg" => "caso.active_vehicle_conflict", "params" => []];
        }

        return true;
    }
}
