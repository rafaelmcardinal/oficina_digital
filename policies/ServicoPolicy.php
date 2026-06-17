<?php

require_once __DIR__ . '/CasoReparacaoPolicy.php';
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../repository/CasoReparacaoRepository.php';

class ServicoPolicy
{
    public function delete($userId, $servico, $caso = null): bool
    {
        // Buscar o caso de reparação se não foi fornecido
        if (!$caso && $servico->getIdCasoReparacao()) {
            $db = DatabaseFactory::getTransaction();
            $casoRepo = new CasoReparacaoRepository($db);
            $caso = $casoRepo->getById($servico->getIdCasoReparacao());
        }
        
        // Validar se a policy do caso de reparação associado é true
        if ($caso) {
            $casoPolicy = new CasoReparacaoPolicy();
            return $casoPolicy->delete($userId, $caso);
        }
        return false;
    }

    public function update($userId, $servico, $caso = null): bool
    {
        // Buscar o caso de reparação se não foi fornecido
        if (!$caso && $servico->getIdCasoReparacao()) {
            $db = DatabaseFactory::getTransaction();
            $casoRepo = new CasoReparacaoRepository($db);
            $caso = $casoRepo->getById($servico->getIdCasoReparacao());
        }
        
        // Validar se a policy do caso de reparação associado é true
        if ($caso) {
            $casoPolicy = new CasoReparacaoPolicy();
            return $casoPolicy->update($userId, $caso);
        }
        return false;
    }

    public function store($userId, $servico, $caso = null): bool
    {
        // Buscar o caso de reparação se não foi fornecido
        if (!$caso && $servico->getIdCasoReparacao()) {
            $db = DatabaseFactory::getTransaction();
            $casoRepo = new CasoReparacaoRepository($db);
            $caso = $casoRepo->getById($servico->getIdCasoReparacao());
        }
        
        // Validar se a policy do caso de reparação associado é true
        if ($caso) {
            $casoPolicy = new CasoReparacaoPolicy();
            return $casoPolicy->store($userId, $caso);
        }
        return false;
    }
}
