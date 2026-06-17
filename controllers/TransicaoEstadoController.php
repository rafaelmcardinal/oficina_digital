<?php

require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../entity/StateEntity.php';

/**
 * TransicaoEstadoController
 * 
 * Controller genérico para gerenciar transições de estado em entidades
 * que estendem StateEntity.
 */
class TransicaoEstadoController
{
    private DBTransaction $db;
    
    public function __construct(?DBTransaction $db = null)
    {
        $this->db = $db ?? DatabaseFactory::getTransaction();
    }

    /**
     * Processar transição de estado
     * 
     * @param string $entityType Nome da entidade (ex: 'CasoReparacao', 'Servico')
     * @param int $entityId ID da entidade
     * @param string $newEstadoCodigo Código do novo estado
     * @return array ['success' => bool, 'message' => string, 'data' => mixed]
     */
    public function processTransition(string $entityType, int $entityId, string $newEstadoCodigo): array
    {
        try {
            // Carregar entidade
            $entity = $this->loadEntity($entityType, $entityId);
            
            if (!$entity) {
                return [
                    'success' => false,
                    'message' => 'Entidade não encontrada',
                    'data' => null
                ];
            }

            // Verificar se é StateEntity
            if (!($entity instanceof StateEntity)) {
                return [
                    'success' => false,
                    'message' => 'Entidade não suporta transições de estado',
                    'data' => null
                ];
            }

            // Obter estado atual
            $estadoAtual = $entity->getEstado();
            $codigoAtual = $estadoAtual ? $estadoAtual->getCodigo() : null;

            // Executar hooks de saída do estado atual (se existir)
            if ($codigoAtual) {
                $this->executeStateHook($entity, 'on' . $this->toCamelCase($codigoAtual) . 'Exit');
            }

            // Executar eventos do estado atual antes da transição
            if ($estadoAtual) {
                $this->executeEvents($entity, $estadoAtual->getEventosArray(), 'before');
            }

            // Mudar o estado diretamente (sem validação - eventos tratam de tudo)
            $entity->setEstadoByCodigo($newEstadoCodigo);
            $novoEstado = $entity->getEstado();

            // Atualizar data de fecho para casos de reparação
            if ($entityType === 'CasoReparacao' && method_exists($entity, 'setDataFecho')) {
                if ($newEstadoCodigo === 'TERMINADO') {
                    $entity->setDataFecho(date('Y-m-d H:i:s'));
                } else {
                    $entity->setDataFecho(null);
                }
            }
            
            // Executar hook de entrada no novo estado
            $this->executeStateHook($entity, 'on' . $this->toCamelCase($newEstadoCodigo) . 'Enter');

            // Executar eventos do novo estado
            if ($novoEstado) {
                $this->executeEvents($entity, $novoEstado->getEventosArray(), 'after');
            }

            // Executar método específico do estado (se existir)
            $this->executeStateMethod($entity, $newEstadoCodigo);

            // Salvar entidade
            $saved = $this->saveEntity($entityType, $entity);
            
            if (!$saved) {
                return [
                    'success' => false,
                    'message' => 'Erro ao salvar alterações',
                    'data' => null
                ];
            }

            // Commit da transação
            $repositoryClass = $entityType . 'Repository';
            $repository = new $repositoryClass($this->db);
            $repository->finishTransaction();

            return [
                'success' => true,
                'message' => 'Transição realizada com sucesso',
                'data' => [
                    'estado_anterior' => $codigoAtual,
                    'estado_novo' => $newEstadoCodigo,
                    'entity' => $entity
                ]
            ];

        } catch (Exception $e) {
            $message = $e->getMessage();
            
            // Se a mensagem é uma chave de tradução (format: entity.key), usar como tal
            if (preg_match('/^[a-z_]+\.[a-z_]+$/', $message)) {
                return [
                    'success' => false,
                    'message' => $message,
                    'data' => null
                ];
            }
            
            // Caso contrário, prepend o prefixo de erro
            return [
                'success' => false,
                'message' => 'Erro ao processar transição: ' . $message,
                'data' => null
            ];
        }
    }

    /**
     * Carregar entidade pelo tipo e ID
     */
    private function loadEntity(string $entityType, int $entityId): ?object
    {
        $repositoryClass = $entityType . 'Repository';
        $repositoryFile = __DIR__ . '/../repository/' . $repositoryClass . '.php';
        
        if (!file_exists($repositoryFile)) {
            throw new Exception("Repository não encontrado: {$repositoryClass}");
        }

        require_once $repositoryFile;
        
        if (!class_exists($repositoryClass)) {
            throw new Exception("Classe de repository não existe: {$repositoryClass}");
        }

        $repository = new $repositoryClass($this->db);
        return $repository->getById($entityId);
    }

    /**
     * Salvar entidade
     */
    private function saveEntity(string $entityType, object $entity): bool
    {
        $repositoryClass = $entityType . 'Repository';
        $repository = new $repositoryClass($this->db);
        
        $result = $repository->edit($entity);
        return $result !== false;
    }

    /**
     * Executar hook de estado (onEstadoEnter, onEstadoExit)
     */
    private function executeStateHook(StateEntity $entity, string $hookName): void
    {
        if (method_exists($entity, $hookName)) {
            $entity->{$hookName}();
        }
    }

    /**
     * Executar método específico do estado (método com nome do código do estado)
     */
    private function executeStateMethod(StateEntity $entity, string $estadoCodigo): void
    {
        $methodName = $this->toCamelCase($estadoCodigo);
        
        if (method_exists($entity, $methodName)) {
            $entity->{$methodName}();
        }
    }

    /**
     * Executar eventos
     */
    private function executeEvents(StateEntity $entity, array $eventos, string $phase): void
    {
        foreach ($eventos as $evento) {
            $methodName = 'on' . ucfirst($evento);
            
            if (method_exists($entity, $methodName)) {
                $entity->{$methodName}($phase);
            }
        }
    }

    /**
     * Converter código de estado para camelCase
     * EM_DIAGNOSTICO -> emDiagnostico
     */
    private function toCamelCase(string $codigo): string
    {
        $parts = explode('_', strtolower($codigo));
        $camelCase = array_shift($parts);
        
        foreach ($parts as $part) {
            $camelCase .= ucfirst($part);
        }
        
        return $camelCase;
    }
}
