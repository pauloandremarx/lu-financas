<?php

namespace App\Helpers;

class AuthHelper
{
    public static function isLogged(): bool
    {
        return isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
    }

    public static function auth(): object
    {
        return (object)[
            'id' => $_SESSION['user'] ?? null,
            'name' => $_SESSION['user_name'] ?? null,
            'email' => $_SESSION['user_email'] ?? null,
            'role' => $_SESSION['user_role'] ?? null,
        ];
    }

    public static function email(): ?string
    {
        $user = self::auth();
        return $user->email ?? null;
    }
}
