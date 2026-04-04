<?php

namespace App\Classes;

class FlashStore
{
    public static function set($key, $message, $alert = 'success')
    {
        if (!isset($_SESSION['messages'][$key])) {
            $_SESSION['messages'][$key] = [
                'message' => $message,
                'alert' => $alert
            ];
        }
    }

    public static function get($key)
    {
        if (isset($_SESSION['messages'][$key])) {
            $flash = $_SESSION['messages'][$key];
            unset($_SESSION['messages'][$key]);

            return $flash;
        }

        return null;
    }

    public static function flashes(array $flashes)
    {
        foreach ($flashes as $key => $message) {
            self::set($key, $message, 'danger');
        }
    }

    public static function getAll()
    {
        if (isset($_SESSION['messages'])) {
            $messages = [];
            foreach ($_SESSION['messages'] as $key => $message) {
                $messages['messages'][$key] = $message;
                unset($_SESSION['messages'][$key]);
            }

            return $messages['messages'] ?? [];
        }
    }

    public static function setOld($data)
    {
        $_SESSION['old'] = $data;
    }

    public static function old($key, $default = null)
    {
        return $_SESSION['old'][$key] ?? $default;
    }

    public static function clearOld()
    {
        unset($_SESSION['old']);
    }

    public static function clear()
    {
        if (isset($_SESSION['messages'])) {
            unset($_SESSION['messages']);
        }
    }

    public static function getMessage($key)
    {
        $flash = self::get($key);
        return $flash['message'] ?? null;
    }
}
