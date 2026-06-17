<?php
require_once __DIR__ . '/../entity/RenderableEntity.php';
require_once __DIR__ . '/../entity/Estado.php';
require_once __DIR__ . '/RendererInterface.php';

/**
 * Class TableRenderer
 *
 * Renders a list of entities (that implement RenderableEntity) into a clean HTML table.
 * Supports optional buttons, custom column definitions, and CSS class overrides.
 *
 * Example:
 * --------
 * $users = [
 *     new UserEntity(['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com']),
 *     new UserEntity(['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.com']),
 * ];
 *
 * $buttons = [
 *     [
 *         'label' => 'Edit',
 *         'url' => fn($u) => '/edit.php?id=' . $u->id,
 *         'class' => 'btn btn-primary',
 *         'visible' => fn($u) => true,
 *     ],
 * ];
 *
 * echo TableRenderer::render($users, 'User Table', [
 *     'buttons' => $buttons,
 *     'classes' => ['table', 'table-striped'],
 * ]);
 */
class TableRenderer implements RendererInterface
{
    /**
     * Render entities into an HTML table.
     */
  public static function render(array $entities, ?string $title = null, ?array $options = null): string
{
    if (empty($entities)) {
        return '<p><em>Não existem dados</em></p>';
    }

    // Normalize options
    $options = $options ?? [];
    $customCols = $options['customCols'] ?? null;
    $classes = $options['classes'] ?? ['table table-striped table-hover align-middle'];
    $classAttr = ' class="' . htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8') . '"';

    // Determine headers and buttons
    $first = $entities[0];
    $buttons = $options['buttons'] ?? (method_exists($first, 'getButtons') ? $first::getButtons() : null);
    $excludeFields = $options['exclude'] ?? [];
    
    // Check if we should show actions column (buttons exist or it's a callable)
    $hasActions = !empty($buttons) || is_callable($buttons);
    $headers = [];

    if (is_array($customCols) && isset($customCols['headers']) && is_array($customCols['headers'])) {
        $headers = $customCols['headers'];
    } elseif (method_exists($first, 'getRenderableFields')) {
        // Extract header labels from getRenderableFields
        $fields = $first->getRenderableFields();
        foreach ($fields as $name => $config) {
            if (in_array($name, $excludeFields, true)) {
                continue;
            }
            if (isset($config['show_in']) && !in_array('view', $config['show_in'], true) && !in_array('list', $config['show_in'], true)) {
                continue;
            }
            $headers[] = $config['label'] ?? ucfirst($name);
        }
    }

    if ($hasActions) {
        $headers[] = 'Ações';
    }

    
    $html = '<div class="table-container">';

    if ($title) {
        $html .= '<h6 class="table-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h3>';
    }
$html .= '<div class="table-responsive">';
    $html .= "<table {$classAttr}>";

    // Header row
    $html .= '<thead><tr>';
    foreach ($headers as $h) {
        $html .= '<th>' . htmlspecialchars((string)$h, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    $html .= '</tr></thead>';

    // Body
    $html .= '<tbody>';

    foreach ($entities as $e) {
        $html .= '<tr>';

        // Get values from getRenderableFields (show_in: view context)
        $rowValues = [];
        $fields = [];
        $data = [];
        
        if (is_array($customCols) && isset($customCols['row']) && is_callable($customCols['row'])) {
            $rowValues = call_user_func($customCols['row'], $e);
        } else if (method_exists($e, 'getRenderableFields')) {
            $fields = $e->getRenderableFields();
            $data = method_exists($e, 'toArray') ? $e->toArray() : get_object_vars($e);
            
            // Build mapping of field names to indices for estado detection
            $fieldIndex = 0;
            $fieldMap = [];
            foreach ($fields as $name => $config) {
                if (in_array($name, $excludeFields, true)) {
                    continue;
                }
                if (isset($config['show_in']) && !in_array('view', $config['show_in'], true) && !in_array('list', $config['show_in'], true)) {
                    continue;
                }
                $fieldMap[$fieldIndex] = ['name' => $name, 'config' => $config];
                $rowValues[] = $data[$name] ?? '';
                $fieldIndex++;
            }
        }

        // Render each cell
        foreach ($rowValues as $idx => $v) {
            $isEstadoField = false;
            
            // Check if this field is an estado field
            if (isset($fieldMap[$idx])) {
                $fieldName = $fieldMap[$idx]['name'];
                $fieldConfig = $fieldMap[$idx]['config'];
                
                if (isset($fieldConfig['type']) && $fieldConfig['type'] === 'estado') {
                    $isEstadoField = true;
                }
            }
            
            // If it's an estado field and we have the estado object, render visually
            if ($isEstadoField && isset($data['estado_obj']) && $data['estado_obj'] instanceof Estado) {
                $cell = $data['estado_obj']->renderForTable();
            }
            // If the cell is an object/array handle gracefully
            else if (is_object($v) || is_array($v)) {
                $cell = htmlspecialchars(json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
            } else {
                $cell = htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
            }
            $html .= '<td>' . $cell . '</td>';
        }

        // Actions column
        if ($hasActions) {
            $html .= '<td>';
            
            // Check if buttons is a callable (function that returns buttons per entity)
            $entityButtons = is_callable($buttons) ? $buttons($e) : $buttons;
            
            foreach ($entityButtons as $b) {
                // basic validation of button structure
                if (!is_array($b)) {
                    continue;
                }
                if (isset($b['visible']) && is_callable($b['visible']) && !$b['visible']($e)) {
                    continue;
                }

                $url = $b['url'] ?? '#';
                $url = is_callable($url) ? $url($e) : $url;
                $label = $b['label'] ?? '';
                $class = $b['class'] ?? 'btn';
                $style = isset($b['style']) ? ' style="' . htmlspecialchars((string)$b['style'], ENT_QUOTES, 'UTF-8') . '"' : '';
                $onclick = isset($b['onclick']) ? ' onclick="' . htmlspecialchars((string)$b['onclick'], ENT_QUOTES, 'UTF-8') . '"' : '';

                $html .= '<a href="' . htmlspecialchars((string)$url, ENT_QUOTES, 'UTF-8') . '"'
                      . ' class="' . htmlspecialchars((string)$class, ENT_QUOTES, 'UTF-8') . '"'
                      . $style . $onclick . '>'
                      . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8')
                      . '</a> ';
            }
            $html .= '</td>';
        }

        $html .= '</tr>';
    }

    $html .= '</tbody></table></div></div>';

    return $html;
}


}
