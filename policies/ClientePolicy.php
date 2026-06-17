<?php

class ClientePolicy
{
    public function delete($userId, $cliente): bool
    {
        return $cliente->getUserId() == $userId;
    }

    public function update($userId, $cliente): bool
    {
        return $cliente->getUserId() == $userId;
    }

    public function store($userId, $cliente): bool
    {
        return true;
    }

    public function view($userId, $cliente): bool
    {
        return $cliente->getUserId() == $userId;
    }
}
