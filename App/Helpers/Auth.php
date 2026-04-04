<?php

use App\Helpers\AuthHelper;

function isLogged()
{
    return AuthHelper::isLogged();
}

function auth()
{
    return AuthHelper::auth();
}

function email()
{
    return AuthHelper::email();
}
