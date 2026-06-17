<?php
require_once __DIR__ . '/../entity/RenderableEntity.php';
require_once __DIR__ . '/../entity/Estado.php';
require_once __DIR__ . '/RendererInterface.php';

/**
 * Class CardRenderer
 *
 * Renders a list of entities into individual cards.
 * Each entity defines its own card fields via getCardFields().
 *
 * Supports:
 * - Optional title
 * - Custom CSS classes
 * - Per-entity action buttons
 *
 * Example:
 * --------
 * $users = [
 *     new UserEntity(['name' => 'Alice', 'email' => 'alice@example.com']),
 *     new UserEntity(['name' => 'Bob', 'email' => 'bob@example.com']),
 * ];
 *
 * $buttons = [
 *     [
 *         'label' => 'View Profile',
 *         'url' => fn($u) => '/profile.php?id=' . $u->id,
 *         'class' => 'btn btn-outline-primary',
 *     ],
 * ];
 *
 * echo CardRenderer::render($users, 'User Cards', [
 *     'buttons' => $buttons,
 *     'classes' => ['card-grid', 'shadow'],
 *     'headerColor' => 'primary', // primary, success, info, warning, danger, secondary, dark
 * ]);
 */
class CardRenderer implements RendererInterface
{
    /**
     * Render entities into cards (HTML).
     */
    public static function render(array $entities, ?string $title = null, ?array $options = null): string
    {
        if (empty($entities)) {
            return '<p><em>Não existem dados</em></p>';
        }

        // Extract rendering options
        $buttonsOption = $options['buttons'] ?? null;
        $headerColor = $options['headerColor'] ?? 'primary';
        $containerClass = $options['containerClass'] ?? 'mb-4';
        $maxWidth = $options['maxWidth'] ?? '900px'; // Default max width

        // Begin output buffering
        ob_start();
        ?>
        <?php foreach ($entities as $entity): ?>
            <?php 
                $fields = $entity->getRenderableFields();
                $data = method_exists($entity, 'toArray') ? $entity->toArray() : get_object_vars($entity);
                $widthStyle = $maxWidth ? ' style="max-width: ' . htmlspecialchars($maxWidth) . '; margin: 0 auto;"' : '';
                
                // Get buttons - can be callable or array
                $buttons = is_callable($buttonsOption) ? $buttonsOption($entity) : ($buttonsOption ?? $entity::getButtons());
                
                // Check if entity has estado and override header color
                $finalHeaderColor = $headerColor;
                if (isset($data['estado_obj']) && $data['estado_obj'] instanceof Estado) {
                    $estadoCor = $data['estado_obj']->getCor();
                    if ($estadoCor) {
                        $finalHeaderColor = null; // Will use custom color
                    }
                }
            ?>
            <div class="card <?= htmlspecialchars($containerClass) ?>"<?= $widthStyle ?>>
                <?php if ($title): ?>
                    <?php if ($finalHeaderColor === null): ?>
                        <div class="card-header text-white" style="background-color: <?= htmlspecialchars($estadoCor) ?>;">
                            <h5 class="mb-0"><?= htmlspecialchars($title) ?></h5>
                        </div>
                    <?php else: ?>
                        <div class="card-header bg-<?= htmlspecialchars($finalHeaderColor) ?> text-white">
                            <h5 class="mb-0"><?= htmlspecialchars($title) ?></h5>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="card-body">
                    <?php
                    $hasBanner = false;
                    if (method_exists($entity, 'getCardBanner')) :
                        $banner = $entity->getCardBanner();
                        $hasBanner = true;
                    ?>
                    <div class="d-flex align-items-center gap-3 p-2 mb-3 border-bottom">
                        <?php if (!empty($banner['image'])): ?>
                            <div class="flex-shrink-0">
                                <img src="<?= htmlspecialchars($banner['image']) ?>" alt="Veículo" style="max-height: 70px; max-width: 100px; object-fit: contain;">
                            </div>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <h4 class="mb-0 fw-bold"><?= htmlspecialchars($banner['title'] ?? '') ?></h4>
                            <?php if (!empty($banner['subtitle'])): ?>
                                <div class="text-muted small"><?= htmlspecialchars($banner['subtitle']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($banner['estado']) && $banner['estado'] instanceof Estado): ?>
                            <div class="flex-shrink-0">
                                <?= $banner['estado']->renderForCard() ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="row">
                        <?php 
                        $fieldCount = 0;
                        foreach ($fields as $name => $config): 
                            // Skip fields not meant for view context
                            if (isset($config['show_in']) && !in_array('view', $config['show_in'], true) && !in_array('card', $config['show_in'], true)) {
                                continue;
                            }
                            $label = $config['label'] ?? ucfirst($name);
                            $value = $data[$name] ?? '';
                            $fieldType = $config['type'] ?? 'text';

                            // Skip empty fields if explicitly configured
                            if (($config['hide_if_empty'] ?? false) && ($value === null || $value === '')) {
                                continue;
                            }

                            // Skip image and estado types when handled by the banner
                            if ($hasBanner && ($fieldType === 'image' || $fieldType === 'estado')) {
                                continue;
                            }

                            $fieldCount++;
                            
                            // Check if this is an estado field
                            $isEstadoField = ($fieldType === 'estado');
                        ?>
                            <div class="col-md-<?= $isEstadoField ? '12' : '6' ?> mb-3">
                                <?php if ($isEstadoField && isset($data['estado_obj']) && $data['estado_obj'] instanceof Estado): ?>
                                    <?= $data['estado_obj']->renderForCard() ?>
                                <?php else: ?>
                                    <p class="mb-1"><strong><?= htmlspecialchars($label) ?>:</strong></p>
                                    <p class="text-muted"><?= htmlspecialchars((string)$value) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($buttons && !empty($buttons)): ?>
                        <div class="card-footer bg-transparent border-top pt-3 mt-3">
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($buttons as $b): ?>
                                    <?php
                                    if (isset($b['visible']) && !$b['visible']($entity)) continue;
                                    $url = is_callable($b['url']) ? $b['url']($entity) : $b['url'];
                                    $style = isset($b['style']) ? ' style="' . htmlspecialchars($b['style']) . '"' : '';
                                    $onclick = isset($b['onclick']) ? ' onclick="' . htmlspecialchars($b['onclick']) . '"' : '';
                                    ?>
                                    <a href="<?= htmlspecialchars($url) ?>"
                                       class="<?= htmlspecialchars($b['class'] ?? 'btn btn-secondary') ?>"<?= $style ?><?= $onclick ?>>
                                        <?= htmlspecialchars($b['label']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php
        return ob_get_clean();
    }
}
