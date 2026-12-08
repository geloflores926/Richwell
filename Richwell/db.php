<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function data_dir(): string
{
    $dir = BASE_PATH . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function read_json_file(string $name, $default)
{
    $path = data_dir() . '/' . $name;
    if (!is_file($path)) {
        return $default;
    }
    $fp = @fopen($path, 'rb');
    if ($fp === false) {
        return $default;
    }
    try {
        if (!flock($fp, LOCK_SH)) { // shared lock for reading
            return $default;
        }
        $raw = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        $data = json_decode($raw ?: '', true);
        return $data === null ? $default : $data;
    } finally {
        fclose($fp);
    }
}

function write_json_file(string $name, $data): bool
{
    $path = data_dir() . '/' . $name;
    $tmp  = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    // Lock so two writers don't overwrite each other
    $lockPath = $path . '.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp === false) {
        return false;
    }
    try {
        if (!flock($lockFp, LOCK_EX)) {
            return false;
        }
        if (file_put_contents($tmp, $json) === false) {
            return false;
        }
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }
        return true;
    } finally {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
        @unlink($tmp);
    }
}

function with_json_lock(string $name, $default, callable $mutator)
{
    $path = data_dir() . '/' . $name;
    $lockPath = $path . '.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp === false) {
        return null;
    }
    try {
        if (!flock($lockFp, LOCK_EX)) {
            return null;
        }

        // Read current data
        $current = $default;
        if (is_file($path)) {
            $raw = file_get_contents($path);
            $decoded = json_decode($raw ?: '', true);
            if ($decoded !== null) {
                $current = $decoded;
            }
        }

        // Let caller change the data
        $newData = $mutator($current);
        if ($newData === null) {
            return null; // cancelled
        }

        // Save safely
        $tmp = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        $json = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false || file_put_contents($tmp, $json) === false) {
            @unlink($tmp);
            return null;
        }
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            return null;
        }
        return $newData;
    } finally {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
    }
}

function get_menu_items(bool $all = false): array
{
    $items = read_json_file('menu.json', null);

    // First run: copy DEFAULT_MENU into menu.json
    if (!is_array($items) || count($items) === 0) {
        $items = [];
        foreach (DEFAULT_MENU as $row) {
            $items[] = [
                'id'          => $row['id'],
                'name'        => $row['name'],
                'description' => $row['description'],
                'price'       => (float) $row['price'],
                'emoji'       => $row['emoji'],
                'image'       => $row['image'],
                'category'    => $row['category'],
                'tags'        => json_decode($row['tags'] ?: '[]', true) ?: [],
                'active'      => (int) $row['active'],
            ];
        }
        write_json_file('menu.json', $items);
    }

    // Hide inactive items unless $all is true
    if (!$all) {
        $items = array_values(array_filter(
            $items,
            function (array $item): bool {
                return (int) ($item['active'] ?? 1) === 1;
            }
        ));
    }

    return $items;
}

function save_menu_items(array $items): void
{
    write_json_file('menu.json', array_values($items));
}

function get_inventory_map(): array
{
    $inv = read_json_file('inventory.json', null);
    if (!is_array($inv)) {
        // First run: set every product to 50
        $inv = [];
        foreach (get_menu_items(true) as $item) {
            $inv[$item['id']] = 50;
        }
        write_json_file('inventory.json', $inv);
    }
    return $inv;
}

function save_inventory_map(array $inv): void
{
    write_json_file('inventory.json', $inv);
}

function get_all_orders(): array
{
    $orders = read_json_file('orders.json', []);
    return is_array($orders) ? $orders : [];
}

function save_all_orders(array $orders): void
{
    write_json_file('orders.json', array_values($orders));
}

function next_order_number(): string
{
    $result = with_json_lock('order_seq.json', ['last' => 1000], function ($data) {
        if (!is_array($data)) {
            $data = ['last' => 1000];
        }
        $last = (int) ($data['last'] ?? 1000);
        $next = $last + 1;
        // Keep numbers in a friendly range
        if ($next > 9999) {
            $next = 1001;
        }
        $data['last'] = $next;
        return $data;
    });

    if ($result === null) {
        // Fallback if lock fails
        $seq = (time() % 9000) + 1000;
        return (string) $seq;
    }
    return (string) $result['last'];
}

function place_order_atomic(array $orderData, array $items): array
{
    // Step 1+2: check and reduce stock under lock
    $invResult = with_json_lock('inventory.json', null, function ($inv) use ($items) {
        if (!is_array($inv)) {
            $inv = [];
            foreach (get_menu_items(true) as $item) {
                $inv[$item['id']] = 50;
            }
        }
        // Check stock
        foreach ($items as $it) {
            $iid = (string) ($it['id'] ?? '');
            $qty = (int) ($it['qty'] ?? 0);
            if ($iid === '' || $qty < 1) continue;
            $stock = (int) ($inv[$iid] ?? 0);
            if ($stock < $qty) {
                return null; // not enough stock
            }
        }
        // Reduce stock
        foreach ($items as $it) {
            $iid = (string) ($it['id'] ?? '');
            $qty = (int) ($it['qty'] ?? 0);
            if ($iid === '' || $qty < 1) continue;
            $inv[$iid] = (int) ($inv[$iid] ?? 0) - $qty;
        }
        return $inv;
    });

    if ($invResult === null) {
        return ['ok' => false, 'error' => 'Not enough stock for one or more items'];
    }

    // Step 3: create order with new ID
    $id = next_order_number();
    $now = date('c');
    $order = array_merge($orderData, [
        'id'         => $id,
        'created_at' => $now,
        'date'       => $now,
        'status'     => 'awaiting-payment',
        'items'      => $items,
    ]);

    // Save order under lock
    $ordersResult = with_json_lock('orders.json', [], function ($orders) use ($order) {
        if (!is_array($orders)) $orders = [];
        $orders[] = $order;
        return array_values($orders);
    });

    if ($ordersResult === null) {
        // If save failed, put stock back
        with_json_lock('inventory.json', [], function ($inv) use ($items) {
            if (!is_array($inv)) $inv = [];
            foreach ($items as $it) {
                $iid = (string) ($it['id'] ?? '');
                $qty = (int) ($it['qty'] ?? 0);
                if ($iid !== '' && $qty > 0) {
                    $inv[$iid] = (int) ($inv[$iid] ?? 0) + $qty;
                }
            }
            return $inv;
        });
        return ['ok' => false, 'error' => 'Could not save order'];
    }

    return ['ok' => true, 'id' => $id, 'order' => $order];
}
