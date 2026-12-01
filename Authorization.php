<?php

class Authorization {
    public static function cekLogin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
            header("Location: login.php");
            exit;
        }
    }

    public static function cekRole($roleDiizinkan) {
        self::cekLogin();
        if ($_SESSION['role'] !== $roleDiizinkan) {
            header("Location: index.php?error=akses_ditolak");
            exit;
        }
    }

    public static function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}