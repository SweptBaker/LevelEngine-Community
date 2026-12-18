<?php
declare(strict_types=1);

function levelbridge_bearer_token(): ?string {
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($authorization === '') {
        $authorization = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    }
    if ($authorization === '' && function_exists('getallheaders')) {
        foreach ((array)getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $authorization = $value;
                break;
            }
        }
    }
    if (!is_string($authorization) || !preg_match('/^(?i:Bearer)[ \t]+([a-f0-9]{64})$/D', trim($authorization, " \t"), $match)) {
        return null;
    }
    return $match[1];
}
