<?php
require_once __DIR__ . '/Auth.php';

class Gate
{
    public static function allows(string $ability, $resource, $context = null): bool
    {
        $policy = self::resolvePolicy($resource);

        if (!$policy || !method_exists($policy, $ability)) {
            return false;
        }
        $uid = Auth::userId();
        return $policy->{$ability}($uid, $resource, $context);
    }

    private static function resolvePolicy($resource)
    {
        $class = get_class($resource);   // e.g. Cliente
        $policyName = $class . 'Policy'; // e.g. ClientePolicy

        $path = __DIR__ . "/../policies/{$policyName}.php";

        if (!file_exists($path)) {
            return null;
        }

        require_once $path;

        return new $policyName;
    }
}
