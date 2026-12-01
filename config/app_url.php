<?php
/**
 * Helper untuk resolve base path aplikasi dan redirect aman.
 * Digunakan saat project berada di subfolder seperti /inventaris.
 */
if (!function_exists('app_base_path')) {
    function app_base_path() {
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        $check_value = $request_uri !== '' ? $request_uri : $script_name;

        if (preg_match('#/inventaris(?:/|$)#i', $check_value)) {
            return '/inventaris';
        }

        return '';
    }
}

if (!function_exists('redirect_to_app_path')) {
    function redirect_to_app_path($target) {
        $base_path = app_base_path();
        $location = $base_path . '/' . ltrim($target, '/');
        header('Location: ' . $location);
        exit;
    }
}
?>
