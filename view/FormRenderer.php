<?php
require_once __DIR__ . '/RendererInterface.php';
require_once __DIR__ . '/../entity/RenderableEntity.php';

/**
 * Class FormRenderer
 *
 * Dynamically renders HTML forms for entities implementing RenderableEntity.
 * Supports:
 *  - Context-based field visibility (create, update, view)
 *  - Field overrides passed at render time
 *
 * Example:
 * --------
 * echo FormRenderer::render([$user], 'Edit User', [
 *     'action' => '/users/update.php',
 *     'method' => 'POST',
 *     'context' => 'update',
 *     'field_overrides' => [
 *         'role' => ['type' => 'hidden', 'default' => 'user'],
 *         'email' => ['label' => 'E-mail Address']
 *     ],
 *     'buttons' => [
 *         ['label' => 'Save', 'type' => 'submit', 'class' => 'btn btn-primary']
 *     ]
 * ]);
 */
class FormRenderer implements RendererInterface
{
    /**
     * Render an HTML form for a given list of entities.
     *
     * @param RenderableEntity[] $entities  List of entities (first is used)
     * @param string|null        $title     Optional form title
     * @param array|null         $options   Options (action, method, context, field_overrides, buttons)
     * @return string Rendered HTML
     */
    public static function render(array $entities, ?string $title = null, ?array $options = null): string
    {
        $htmml = "";
        if (empty($entities)) {
            return "<div class='alert alert-warning'>No entity data provided.</div>";
        }

        $entity = $entities[0];
        if (!($entity instanceof RenderableEntity)) {
            throw new InvalidArgumentException('Entities must implement RenderableEntity');
        }

        $context = $options['context'] ?? 'create';
        $action = $options['action'] ?? '#';
        $method = strtoupper($options['method'] ?? 'POST');
        $fieldOverrides = $options['field_overrides'] ?? [];

        // Merge overrides into default fields
        $fields = self::mergeFieldOverrides(
            $entity->getRenderableFields(),
            $fieldOverrides
        );

        // Convert entity data to array if needed
        $data = method_exists($entity, 'toArray') ? $entity->toArray() : get_object_vars($entity);

        // Get custom HTML if provided
        $prependHtml = $options['prepend_html'] ?? '';
        $appendHtml = $options['append_html'] ?? '';

        // --- Begin Form Rendering ---
        $html = "<form action='{$action}' method='{$method}' class='form-renderer p-3 border rounded shadow-sm'>";
        if ($title) {
            $html .= "<h4 class='mb-3'>{$title}</h4>";
        }

        // Add custom HTML before fields
        if ($prependHtml) {
            $html .= $prependHtml;
        }

        foreach ($fields as $name => $config) {
            // Skip if not meant to show for this context
            if (isset($config['show_in']) && !in_array($context, $config['show_in'], true)) {
                continue;
            }

            $label = htmlspecialchars($config['label'] ?? ucfirst($name));
            $type = $config['type'] ?? 'text';
            $value = htmlspecialchars($data[$name] ?? ($config['default'] ?? ''));

            $readonly = !empty($config['readonly']) ? 'readonly' : '';
            $disabled = !empty($config['disabled']) ? 'disabled' : '';
            
            // Build additional attributes (step, min, max, placeholder, etc.)
            $additionalAttrs = '';
            if (isset($config['step'])) {
                $additionalAttrs .= ' step="' . htmlspecialchars($config['step']) . '"';
            }
            if (isset($config['min'])) {
                $additionalAttrs .= ' min="' . htmlspecialchars($config['min']) . '"';
            }
            if (isset($config['max'])) {
                $additionalAttrs .= ' max="' . htmlspecialchars($config['max']) . '"';
            }
            if (isset($config['placeholder'])) {
                $additionalAttrs .= ' placeholder="' . htmlspecialchars($config['placeholder']) . '"';
            }

            $html .= "<div class='mb-3'>";
            if ($type !== 'hidden') {
                $html .= "<label for='{$name}' class='form-label'>{$label}</label>";
            }

            switch ($type) {
                case 'textarea':
                    $html .= "<textarea class='form-control' name='{$name}' id='{$name}' {$readonly} {$disabled}>{$value}</textarea>";
                    break;

                case 'select':
                    $optionsList = $config['options'] ?? [];
                    $html .= "<select class='form-select' name='{$name}' id='{$name}' {$disabled}>";
                    foreach ($optionsList as $optValue => $optLabel) {
                        $selected = ($value == $optValue) ? 'selected' : '';
                        $html .= "<option value='{$optValue}' {$selected}>{$optLabel}</option>";
                    }
                    $html .= "</select>";
                    break;

                default:
                    $html .= "<input type='{$type}' class='form-control' id='{$name}' name='{$name}' value='{$value}' {$readonly} {$disabled}{$additionalAttrs}>";
                    break;
            }

            $html .= "</div>";
        }

        // Add custom HTML after fields
        if ($appendHtml) {
            $html .= $appendHtml;
        }

        // Buttons
        if (!empty($options['buttons'])) {
            $html .= "<div class='form-actions mt-3'>";
            foreach ($options['buttons'] as $button) {
                $label = htmlspecialchars($button['label'] ?? 'Submit');
                $type = htmlspecialchars($button['type'] ?? 'submit');
                $class = htmlspecialchars($button['class'] ?? 'btn btn-primary');
                $onclick = isset($button['onclick']) ? "onclick='{$button['onclick']}'" : '';
                $id = isset($button['id']) ? "id='{$button['id']}'" : '';
                $disabled = !empty($button['disabled']) ? 'disabled' : '';
                $html .= "<button type='{$type}' class='{$class}' {$id} {$onclick} {$disabled}>{$label}</button> ";
            }
            $html .= "</div>";
        }

        $html .= "</form>";
        return $html;
    }

    /**
     * Merge default fields with overrides.
     * If an override exists, it replaces or merges the default field config.
     *
     * @param array $defaultFields
     * @param array $overrides
     * @return array
     */
    private static function mergeFieldOverrides(array $defaultFields, array $overrides): array
    {
        foreach ($overrides as $key => $overrideConfig) {
            if (isset($defaultFields[$key])) {
                // Merge, override takes precedence
                $defaultFields[$key] = array_merge($defaultFields[$key], $overrideConfig);
            } else {
                // Add new field that wasn't originally in the entity
                $defaultFields[$key] = $overrideConfig;
            }
        }

        return $defaultFields;
    }
}
