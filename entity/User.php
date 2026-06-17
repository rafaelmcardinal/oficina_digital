<?php

include_once __DIR__ . '/BaseEntity.php';

/**
 * Class User
 *
 * Represents a user in the system.
 * Extends BaseEntity for common entity functionality.
 */
class User extends BaseEntity
{
    // --- Properties ---
    protected ?int $uid = null;
    protected ?string $empresa = null;
    protected ?string $referencia = null;
    protected ?string $tipo = null;
    protected ?string $email = null;
    protected ?string $pwd = null;
    protected ?string $pessoa_responsavel = null;
    protected ?string $conector = null;
    protected ?string $conta_corrente = null;
    protected ?bool $email_enviado = null;
    protected ?string $expert_responsavel = null;
    protected ?string $nif = null;
    protected ?bool $desativada = null;
    protected ?bool $can_create_contract = null;
    protected ?bool $beta_od = null;
    protected ?string $conta_autodata = null;
    protected ?string $conta_autodata_pw = null;

    // --- Getters ---
    public function getUid(): ?int { return $this->uid; }
    public function getEmpresa(): ?string { return $this->empresa; }
    public function getReferencia(): ?string { return $this->referencia; }
    public function getTipo(): ?string { return $this->tipo; }
    public function getEmail(): ?string { return $this->email; }
    public function getPwd(): ?string { return $this->pwd; }
    public function getPessoaResponsavel(): ?string { return $this->pessoa_responsavel; }
    public function getConector(): ?string { return $this->conector; }
    public function getContaCorrente(): ?string { return $this->conta_corrente; }
    public function isEmailEnviado(): ?bool { return $this->email_enviado; }
    public function getExpertResponsavel(): ?string { return $this->expert_responsavel; }
    public function getNif(): ?string { return $this->nif; }
    public function isDesativada(): ?bool { return $this->desativada; }
    public function canCreateContract(): ?bool { return $this->can_create_contract; }
    public function isBetaOd(): ?bool { return $this->beta_od; }
    public function getContaAutodata(): ?string { return $this->conta_autodata; }
    public function getContaAutodataPw(): ?string { return $this->conta_autodata_pw; }
    public function getDisplayName(){
        return $this->empresa;
    }
    // --- Setters ---

    // --- Validation ---
    /**
     * Validate the entity.
     * For now, always returns true.
     *
     * @return bool
     */
    public function validate(): bool
    {
        return true;
    }

    // --- Convert to array ---
    /**
     * Returns all entity properties as an associative array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'empresa' => $this->empresa,
            'referencia' => $this->referencia,
            'tipo' => $this->tipo,
            'email' => $this->email,
            'pwd' => $this->pwd,
            'pessoa_responsavel' => $this->pessoa_responsavel,
            'conector' => $this->conector,
            'conta_corrente' => $this->conta_corrente,
            'email_enviado' => $this->email_enviado,
            'expert_responsavel' => $this->expert_responsavel,
            'nif' => $this->nif,
            'desativada' => $this->desativada,
            'can_create_contract' => $this->can_create_contract,
            'beta_od' => $this->beta_od,
            'conta_autodata' => $this->conta_autodata,
            'conta_autodata_pw' => $this->conta_autodata_pw,
        ];
    }
}
