<?php
require_once __DIR__ . '/RendererInterface.php';
require_once __DIR__ . '/TableRenderer.php';
require_once __DIR__ . '/CardRenderer.php';
require_once __DIR__ . '/FormRenderer.php';

/**
 * Class RendererFactory
 *
 * Provides a unified entry point to obtain different renderers (TableRenderer, CardRenderer, etc.)
 * depending on the desired view type. This makes it easy to switch between visual representations
 * without changing business logic or controller code.
 *
 * Example:
 * --------
 * $users = [
 *     new UserEntity(['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com']),
 *     new UserEntity(['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.com']),
 * ];
 *
 * // Create a table renderer
 * $tableRenderer = RendererFactory::make('table');
 * echo $tableRenderer::render($users, 'User Table');
 *
 * // Create a card renderer
 * $cardRenderer = RendererFactory::make('card');
 * echo $cardRenderer::render($users, 'User Cards');
 *
 * // Or call directly in one line
 * echo RendererFactory::render('table', $users, 'User List');
 */
class RendererFactory
{
    /**
     * Creates an instance (class reference) of the desired renderer.
     *
     * @param string $type Renderer type ('table' or 'card')
     * @return RendererInterface
     *
     * @throws InvalidArgumentException if an invalid type is provided
     */
    public static function make(string $type): RendererInterface
    {
        $type = strtolower($type);

        return match ($type) {
            'table' => new TableRenderer(),
            'card' => new CardRenderer(),
            'form' => new FormRenderer(),
            default => throw new InvalidArgumentException("Unknown renderer type: $type")
        };
    }

    /**
     * Convenience method: directly render entities without manually instantiating the renderer.
     *
     * @param string             $type     Renderer type ('table' or 'card')
     * @param RenderableEntity[] $entities List of entities to render
     * @param string|null        $title    Optional title to display above the renderer
     * @param array|null         $options  Optional configuration array (buttons, classes, etc.)
     *
     * @return string Rendered HTML output
     */
    public static function render(string $type, array $entities, ?string $title = null, ?array $options = null): string
    {
        $renderer = self::make($type);
        return $renderer::render($entities, $title, $options);
    }
}
