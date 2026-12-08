<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $menu = get_menu_items(false);
    $inv  = get_inventory_map();
    $items = [];
    foreach ($menu as $m) {
        $items[] = [
            'id'       => $m['id'],
            'name'     => $m['name'],
            'category' => $m['category'] ?? '',
            'emoji'    => $m['emoji'] ?? '',
            'image'    => $m['image'] ?? '',
            'active'   => (int) ($m['active'] ?? 1),
            'stock'    => (int) ($inv[$m['id']] ?? 0),
        ];
    }
    json_response(['ok' => true, 'items' => $items]);
}

if ($method === 'POST') {
    require_staff_api();
    require_csrf();

    $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
    $inv = get_inventory_map();

    $updates = [];
    if (isset($body['updates']) && is_array($body['updates'])) {
        $updates = $body['updates'];
    } elseif (isset($body['item_id'])) {
        $updates[] = ['item_id' => $body['item_id'], 'stock' => $body['stock'] ?? 0];
    }

    foreach ($updates as $u) {
        $id = (string) ($u['item_id'] ?? '');
        if ($id === '') continue;
        $inv[$id] = max(0, (int) ($u['stock'] ?? 0)); // never go below 0
    }
    save_inventory_map($inv);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
