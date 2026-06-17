<?php

/**
 * Class ButtonHelper
 * 
 * Provides reusable button configurations for common actions
 */
class ButtonHelper
{
    /**
     * Returns a "Back" button configuration that uses browser history
     * 
     * @param string $class Optional CSS classes
     * @return array Button configuration
     */
    public static function back(string $class = 'btn btn-small btn-outline-secondary'): array
    {
        return [
            'label' => 'Voltar',
            'url'   => 'javascript:history.back()',
            'class' => $class
        ];
    }

    /**
     * Returns a "Create" button configuration
     * 
     * @param string $label Button label
     * @param string $url Target URL
     * @param string $class Optional CSS classes
     * @return array Button configuration
     */
    public static function create(string $label, string $url, string $class = 'btn btn-small btn-outline-success'): array
    {
        return [
            'label' => $label,
            'url'   => $url,
            'class' => $class
        ];
    }

    /**
     * Returns an "Edit" button configuration
     * 
     * @param string $label Button label
     * @param string $url Target URL
     * @param string $class Optional CSS classes
     * @return array Button configuration
     */
    public static function edit(string $label, string $url, string $class = 'btn btn-small btn-outline-primary'): array
    {
        return [
            'label' => $label,
            'url'   => $url,
            'class' => $class
        ];
    }
}
