<?php
/**
 * Fonctions communes d'authentification de l'administration.
 * Ce fichier peut aussi être inclus par Youness pour protéger A2.
 */

if (!function_exists('startSecureSession')) {
    function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

startSecureSession();

if (!function_exists('isAdmin')) {
    function isAdmin(): bool
    {
        return isset($_SESSION['admin_id']) && (int) $_SESSION['admin_id'] === 1;
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin(): void
    {
        if (!isAdmin()) {
            header('Location: login.php');
            exit;
        }
    }
}
