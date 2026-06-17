<?php
require_once __DIR__ . '/BaseEntity.php';

/**
 * Interface RenderableEntity
 *
 * This interface defines the structure that any "renderable" entity must follow.
 * Entities that implement this interface can be displayed using different renderers
 * (e.g., tables, cards, forms, etc.) through a unified approach.
 *
 * All rendering is accomplished using:
 * - getRenderableFields(): Returns field metadata for dynamic rendering
 * - toArray(): Returns entity data for population into templates
 * - getButtons(): Returns action buttons for the entity
 *
 * Example:
 * --------
 * class UserEntity extends BaseEntity implements RenderableEntity {
 *     public function getRenderableFields(): array {
 *         return [
 *             'name' => ['label' => 'User Name', 'type' => 'text', 'show_in' => ['view','create','update']],
 *             'email' => ['label' => 'E-mail', 'type' => 'email', 'show_in' => ['view','create','update']],
 *         ];
 *     }
 *
 *     public function toArray(): array {
 *         return ['name' => $this->name, 'email' => $this->email];
 *     }
 *
 *     public static function getButtons(): array {
 *         return [
 *             ['label' => 'Edit', 'url' => fn($u) => '/edit?id=' . $u->id, 'class' => 'btn btn-primary'],
 *         ];
 *     }
 * }
 */
interface RenderableEntity
{
    /**
     * Returns an array of cell values to be displayed as buttons in a table or card
     *
     * @return array
     */
    public static function getButtons(): array;

    /**
     * Returns an array of renderable fields.
     * Each field can have metadata like:
     * [
     *   'label' => 'User Name',
     *   'type' => 'text',
     *   'default' => '',
     *   'options' => [...],
     *   'show_in' => ['create', 'update', 'view'] // context filter
     * ]
     *
     * @return array
     */
    public function getRenderableFields(): array;
}
