<?php

class CasoReparacaoPolicy
{
    public function delete($userId, $caso): bool
    {
        $createdBy = $caso->getCreatedBy();
        return $createdBy == $userId;
    }

    public function update($userId, $caso): bool
    {
        $createdBy = $caso->getCreatedBy();
        return $createdBy == $userId;
    }

    public function downloadPdf($userId, $caso): bool
    {
        $createdBy = $caso->getCreatedBy();
        return $createdBy == $userId;
    }

    public function store($userId, $caso): bool
    {
        return true;
    }
}
