<?php

/**
 * Interface RendererInterface
 *
 * Defines a common contract for all renderers (e.g., table, card, etc.).
 * This allows you to swap out different renderers without changing your entity logic.
 *
 * Example:
 * --------
 * $users = [new UserEntity(...), new UserEntity(...)];
 *
 * echo TableRenderer::render($users, 'User List');
 * echo CardRenderer::render($users, 'User Cards');
 */
interface RendererInterface
{
    /**
     * Render a list of entities into HTML.
     *
     * @param RenderableEntity[] $entities  The entities to render.
     * @param string|null        $title     Optional section title.
     * @param array|null         $options   Optional renderer-specific options:
     *                                      - 'buttons'   => array of action buttons (label, url, class, visible)
     *                                      - 'classes'   => CSS classes for table/card containers
     *                                      - 'customCols'=> allows overriding default columns/fields
     *
     * @return string Rendered HTML content
     */
    public static function render(array $entities, ?string $title = null, ?array $options = null): string;
}
