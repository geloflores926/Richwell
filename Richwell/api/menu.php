<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $all = isset($_GET['all']) && $_GET['all'] === '1';
    $items = get_menu_items($all);
    $inv = get_inventory_map();
    foreach ($items as &$r) {
        $r['price']  = (float) ($r['price'] ?? 0);
        $r['stock']  = (int) ($inv[$r['id']] ?? 0); // attach current stock
        $r['active'] = (int) ($r['active'] ?? 1);
        if (!is_array($r['tags'] ?? null)) {
            $r['tags'] = [];
        }
    }
    unset($r);
    json_response(['ok' => true, 'items' => $items]);
}

if ($method === 'POST') {
    require_staff_api(true); // manager only
    require_csrf();

    $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
    $action = $body['action'] ?? 'save';
    $item   = $body['item'] ?? [];
    $items  = get_menu_items(true);

    // Soft-delete: set active = 0
    if ($action === 'delete') {
        $id = (string) ($item['id'] ?? '');
        if ($id === '') json_response(['ok' => false, 'error' => 'Missing id'], 400);
        foreach ($items as &$row) {
            if ($row['id'] === $id) $row['active'] = 0;
        }
        unset($row);
        save_menu_items($items);
        json_response(['ok' => true]);
    }

    // Restore a soft-deleted item
    if ($action === 'restore') {
        $id = (string) ($item['id'] ?? '');
        if ($id === '') json_response(['ok' => false, 'error' => 'Missing id'], 400);
        foreach ($items as &$row) {
            if ($row['id'] === $id) $row['active'] = 1;
        }
        unset($row);
        save_menu_items($items);
        json_response(['ok' => true]);
    }

    // Save (create or update)
    $id = trim((string) ($item['id'] ?? ''));
    if ($id === '') {
        // Make a simple id from the name
        $id = strtolower(preg_replace('/[^a-z0-9]+/i', '-', (string) ($item['name'] ?? 'item'))) . '-' . substr(uniqid(), -4);
    }
    $name  = trim((string) ($item['name'] ?? ''));
    $price = (float) ($item['price'] ?? 0);
    if ($name === '') json_response(['ok' => false, 'error' => 'Name required'], 400);

    $tags = $item['tags'] ?? [];
    if (!is_array($tags)) $tags = [];

    $newRow = [
        'id'          => $id,
        'name'        => $name,
        'description' => (string) ($item['description'] ?? ''),
        'price'       => $price,
        'emoji'       => (string) ($item['emoji'] ?? ''),
        'image'       => (string) ($item['image'] ?? ''),
        'category'    => (string) ($item['category'] ?? 'meals'),
        'tags'        => array_values($tags),
        'active'      => 1,
    ];

    $found = false;
    foreach ($items as &$row) {
        if ($row['id'] === $id) {
            $row = $newRow;
            $found = true;
            break;
        }
    }
    unset($row);

    // New item: also give it starting stock
    if (!$found) {
        $items[] = $newRow;
        $inv = get_inventory_map();
        if (!isset($inv[$id])) {
            $inv[$id] = 50;
            save_inventory_map($inv);
        }
    }
    save_menu_items($items);
    json_response(['ok' => true, 'id' => $id]);
}

json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
