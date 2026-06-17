<?php

/**
 * BaseModel
 * 
 * A generic model class for database entities.
 * 
 * Common fields:
 * - id
 * - created_at
 * - updated_at
 * - created_by
 * - updated_by
 * 
 * Should have this structure
 *   // --- Properties ---
 *   // --- Getters ---
 *   // --- Setters ---
 *   // --- Renderable Methods ---
 *   // --- Convert to Array ---
 *   // --- Validation / Business Logic ---
 */

abstract class BaseEntity
{
    protected ?int $id = null;
    protected ?string $created_at = null;
    protected ?string $updated_at = null;
    protected ?int $created_by = null;
    protected ?int $updated_by = null;

    public function __construct(array $data = [])
    {
        $this->fill($data);
    }

    /**
     * Fill model attributes from array
     */
    public function fill(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    abstract public function toArray(): array;

    protected function toArrayPrefixed($prefix) : array
    {
        return $this->prefixArray($prefix,$this->toArray());
       
    }

    protected function prefixArray($prefix,$array) : array
    {

        foreach($array as $k=>$v){
            $array[$prefix."-".$k] = $v;
            unset($array[$k]);
        }

        return $array; 
    }
    protected function baseToArray(): array
    {
        return [
            'id'         => $this->id ?? null,
            'created_at' => $this->created_at ?? null,
            'updated_at' => $this->updated_at ?? null,
            'created_by' => $this->created_by ?? null,
            'updated_by' => $this->updated_by ?? null,
        ];
    }

    // --- Getters ---
    public function getId(): ?int { return $this->id; }
    public function getCreatedAt(): ?string { return $this->created_at; }
    public function getUpdatedAt(): ?string { return $this->updated_at; }
    public function getCreatedBy(): ?int { return $this->created_by; }
    public function getUpdatedBy(): ?int { return $this->updated_by; }
    abstract public function getDisplayName();

    // --- Setters ---
    public function setUpdatedAt(string $updated_at): self { $this->updated_at = $updated_at; return $this; }
    public function setUpdatedBy(int $updated_by): self { $this->updated_by = $updated_by; return $this; }

    /**
     * Update timestamps automatically
     */
     public function touch(?int $userId = null): void
    {
        $this->updated_at = date('Y-m-d H:i:s');
        if ($userId !== null) {
            $this->updated_by = $userId;
        }
    }
    
    abstract protected function validate();


}