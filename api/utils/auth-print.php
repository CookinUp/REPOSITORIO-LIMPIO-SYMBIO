<?php

function authenticatePrintRequest(): array {
    $queryToken = getParam('token', '');
    if (is_string($queryToken) && $queryToken !== '' && empty($_SERVER['HTTP_AUTHORIZATION']) && empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer '.$queryToken;
    }
    $user = Auth::authenticate();
    Auth::requireActiveLicense($user);
    header('Referrer-Policy: no-referrer');
    return $user;
}
