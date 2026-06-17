<?php

class TipoServicoPolicy
{
    public function delete($userId, $tipo): bool
    {
        return true;
    }

    public function update($userId, $tipo): bool
    {
        return true;
    }

    public function store($userId, $tipo): bool
    {
        return true;
    }
}
