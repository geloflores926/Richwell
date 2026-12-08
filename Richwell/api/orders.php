<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $orders = get_all_orders();
    $status = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
    if ($status !== '' && $status !== 'all') {
        $orders = array_values(array_filter($orders, fn($o) => ($o['status'] ?? '') === $status));
    }
    usort($orders, fn($a, $b) => strcmp(
        (string)($b['created_at'] ?? $b['date'] ?? ''),
        (string)($a['created_at'] ?? $a['date'] ?? '')
    ));
    json_response(['ok' => true, 'orders' => $orders]);
}

if ($method === 'POST') {
    $rawBody = file_get_contents('php://input') ?: '{}';
    $body = json_decode($rawBody, true) ?: [];
    $action = $body['action'] ?? '';

    if ($action === 'place') {
        $name      = trim((string) ($body['name'] ?? ''));
        $studentId = trim((string) ($body['studentId'] ?? ''));
        $orderType = trim((string) ($body['orderType'] ?? ''));
        $payment   = trim((string) ($body['payment'] ?? ''));
        $clientItems = $body['items'] ?? [];
        $notes     = trim((string) ($body['notes'] ?? ''));

        if ($name === '' || $studentId === '' || !is_array($clientItems) || count($clientItems) === 0) {
            json_response(['ok' => false, 'error' => 'Invalid order data'], 400);
        }

        // Always use server prices (do not trust the client)
        $menu = get_menu_items(false);
        $menuById = [];
        foreach ($menu as $m) {
            $menuById[$m['id']] = $m;
        }

        $normalized = [];
        $total = 0.0;
        foreach ($clientItems as $it) {
            $iid = (string) ($it['id'] ?? '');
            $qty = (int) ($it['qty'] ?? 0);
            if ($iid === '' || $qty < 1) continue;
            if (!isset($menuById[$iid])) {
                json_response(['ok' => false, 'error' => "Unknown or inactive item: $iid"], 400);
            }
            $price = (float) $menuById[$iid]['price'];
            $normalized[] = [
                'id'    => $iid,
                'name'  => $menuById[$iid]['name'],
                'price' => $price,
                'qty'   => $qty,
            ];
            $total += $price * $qty;
        }

        if (count($normalized) === 0) {
            json_response(['ok' => false, 'error' => 'No valid items'], 400);
        }

        $orderData = [
            'name'      => $name,
            'studentId' => $studentId,
            'orderType' => $orderType,
            'payment'   => $payment,
            'total'     => round($total, 2),
            'notes'     => $notes,
        ];

        // Check stock, reduce stock, and save order in one safe step
        $result = place_order_atomic($orderData, $normalized);
        if (!$result['ok']) {
            json_response(['ok' => false, 'error' => $result['error'] ?? 'Order failed'], 400);
        }
        json_response(['ok' => true, 'id' => $result['id'], 'total' => $orderData['total']]);
    }

    if ($action === 'status') {
        require_staff_api();
        require_csrf();

        $id     = trim((string) ($body['id'] ?? ''));
        $status = trim((string) ($body['status'] ?? ''));
        $allowed = ['awaiting-payment', 'pending', 'preparing', 'ready', 'completed', 'cancelled', 'denied', 'no-show'];
        if ($id === '' || !in_array($status, $allowed, true)) {
            json_response(['ok' => false, 'error' => 'Invalid status update'], 400);
        }

        $found = false;
        $updated = with_json_lock('orders.json', [], function ($orders) use ($id, $status, &$found) {
            if (!is_array($orders)) $orders = [];
            foreach ($orders as &$o) {
                if ((string)($o['id'] ?? '') === $id) {
                    $prev = strtolower((string)($o['status'] ?? 'awaiting-payment'));
                    // Put stock back when order is cancelled / denied / no-show
                    $terminal = ['cancelled', 'denied', 'completed', 'no-show'];
                    if (in_array($status, ['cancelled', 'denied', 'no-show'], true)
                        && !in_array($prev, $terminal, true)) {
                        with_json_lock('inventory.json', [], function ($inv) use ($o) {
                            if (!is_array($inv)) $inv = [];
                            foreach ($o['items'] ?? [] as $it) {
                                $iid = (string) ($it['id'] ?? '');
                                $qty = (int) ($it['qty'] ?? 0);
                                if ($iid !== '' && $qty > 0) {
                                    $inv[$iid] = (int) ($inv[$iid] ?? 0) + $qty;
                                }
                            }
                            return $inv;
                        });
                    }
                    $o['status'] = $status;
                    $found = true;
                    break;
                }
            }
            unset($o);
            return $orders;
        });

        if ($updated === null || !$found) {
            json_response(['ok' => false, 'error' => 'Order not found'], 404);
        }
        json_response(['ok' => true]);
    }

    json_response(['ok' => false, 'error' => 'Unknown action'], 400);
}

json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
