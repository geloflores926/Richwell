<?php

declare(strict_types=1);

require_once __DIR__ . '/JsonStore.php';
require_once __DIR__ . '/MenuRepository.php';
require_once __DIR__ . '/InventoryRepository.php';

class OrderService
{
    private JsonStore $store;
    private MenuRepository $menu;
    private InventoryRepository $inventory;

    public function __construct(
        JsonStore $store,
        MenuRepository $menu,
        InventoryRepository $inventory
    ) {
        $this->store     = $store;
        $this->menu      = $menu;
        $this->inventory = $inventory;
    }

    public function all(): array
    {
        $orders = $this->store->read('orders.json', []);
        return is_array($orders) ? $orders : [];
    }

    public function saveAll(array $orders): bool
    {
        return $this->store->write('orders.json', array_values($orders));
    }

    public function nextNumber(): string
    {
        $result = $this->store->withLock('order_seq.json', ['last' => 1000], function ($data) {
            if (!is_array($data)) {
                $data = ['last' => 1000];
            }
            $last = (int) ($data['last'] ?? 1000);
            $next = $last + 1;
            if ($next > 9999) {
                $next = 1001;
            }
            $data['last'] = $next;
            return $data;
        });

        if ($result === null) {
            return (string) ((time() % 9000) + 1000);
        }
        return (string) $result['last'];
    }

    public function place(array $orderMeta, array $rawItems): array
    {
        // Build authoritative line items from menu (ignore client prices)
        $menuMap = [];
        foreach ($this->menu->all(true) as $m) {
            $menuMap[$m['id']] = $m;
        }

        $lines   = [];
        $idQty   = [];
        $total   = 0.0;

        foreach ($rawItems as $row) {
            $id  = (string) ($row['id'] ?? '');
            $qty = max(1, (int) ($row['qty'] ?? $row['quantity'] ?? 1));
            if ($id === '' || !isset($menuMap[$id])) {
                continue;
            }
            $item   = $menuMap[$id];
            $price  = (float) $item['price'];
            $sub    = $price * $qty;
            $total += $sub;
            $lines[] = [
                'id'       => $id,
                'name'     => $item['name'],
                'price'    => $price,
                'qty'      => $qty,
                'subtotal' => $sub,
            ];
            $idQty[$id] = ($idQty[$id] ?? 0) + $qty;
        }

        if (count($lines) === 0) {
            return ['ok' => false, 'error' => 'No valid items'];
        }

        // Atomic stock check + decrement
        if (!$this->inventory->decrementMany($idQty)) {
            return ['ok' => false, 'error' => 'Insufficient stock for one or more items'];
        }

        $orderId = $this->nextNumber();
        $order   = array_merge($orderMeta, [
            'id'         => $orderId,
            'items'      => $lines,
            'total'      => round($total, 2),
            'status'     => 'pending',
            'created_at' => date('c'),
        ]);

        $orders   = $this->all();
        $orders[] = $order;
        if (!$this->saveAll($orders)) {
            // Restore stock on rare write failure
            $this->inventory->restoreMany($idQty);
            return ['ok' => false, 'error' => 'Could not save order'];
        }

        return ['ok' => true, 'id' => $orderId, 'order' => $order];
    }

    public function updateStatus(string $id, string $status): bool
    {
        $orders = $this->all();
        $found  = false;
        foreach ($orders as &$o) {
            if (($o['id'] ?? '') === $id) {
                $o['status'] = $status;
                $found = true;
                break;
            }
        }
        unset($o);
        return $found ? $this->saveAll($orders) : false;
    }
}
