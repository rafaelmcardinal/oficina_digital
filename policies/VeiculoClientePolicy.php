<?php

class VeiculoClientePolicy
{
    public function delete($userId, VeiculoCliente $oVeiculoCliente ): bool
    {
        return $oVeiculoCliente->getCliente()->getUserId() == $userId;
    }

    public function update($userId, VeiculoCliente $oVeiculoCliente): bool
    {
        if ($oVeiculoCliente->getVeiculo()->getValidado()) {
            return false;
        }
        return $oVeiculoCliente->getCliente()->getUserId() == $userId;
    }

    public function store($userId, $cliente): bool
    {
        return true;
    }
}
