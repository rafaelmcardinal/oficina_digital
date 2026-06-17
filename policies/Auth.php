<?php

include_once __DIR__ . '/../config/Config.php';
include_once __DIR__ . '/../view/Redirect.php';

class Auth
{
    public static function check()
    {
        self::startSession();
        $role = $_SESSION['u_role'] ?? null;
        return isset($_SESSION['u_uid']) && $role !== null && $role === 'client';
    }

    public static function userId()
    {
        self::startSession();
        return $_SESSION['u_uid'] ?? null;
    }

    public static function role()
    {
        self::startSession();
        return $_SESSION['u_role'] ?? null;
    }

    public static function requireAuth()
    {
        if (!self::check()) {
            Config::load();
            $loginLink = Config::get('app.login_link', '/login');
            Redirect::to($loginLink,'auth.required',[],'error');
        }
    }
    private static function startSession() 
    {
        if(session_id() == '') {
            session_start();
        }   
    }
}
