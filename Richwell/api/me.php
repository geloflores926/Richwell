<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = current_staff();
json_response([
    'ok'   => true,
    'user' => $user,
    'csrf' => csrf_token(),
]);
