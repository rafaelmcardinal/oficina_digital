<?php

require_once __DIR__ . '/../policies/Gate.php';
require_once __DIR__ . '/../policies/Auth.php';
require_once __DIR__ . '/../view/Redirect.php';

abstract class BaseController
{
    protected static function authorize(string $ability, $resource, $msg = 'auth.not_authorized', $context = null): void
    {
        if (!Gate::allows($ability, $resource, $context)) {
            Redirect::to('/login',$msg, [],'warning');
        }
    }

     protected static function requireAuth(): void
    {
        Auth::check();
    }
}
