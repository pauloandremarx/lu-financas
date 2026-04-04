<?php

use App\Classes\FlashStore;

function getFlash(string $key)
{
    $flash = FlashStore::get($key);

    if (isset($flash['message'])) {
        return $flash['message'];
    }
    
    return '';
}

function getFlashModal(string $key)
{
    $flash = FlashStore::get($key);

    if (isset($flash['message'])) {
        return $flash['message'];
    }
    
    return '';
}

function old(string $key)
{
    $flash = FlashStore::get('old_' . $key);

    return $flash['message'] ?? '';
}
