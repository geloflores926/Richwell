<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/MenuRepositoryMySQL.php';
require_once __DIR__ . '/InventoryRepositoryMySQL.php';

class OrderServiceMySQL
{
    private PDO $db;
    private MenuRepositoryMySQL $menu;
    private InventoryRepositoryMySQL $inventory;

    public function __construct()
    {
        $this->db        = Database::connection();
        $this->menu      = new MenuRepositoryMySQL();
        $this->inventory = new InventoryRepositoryMySQL();
    }

    public function place(array $customer, array $items): array
    {
        $name      = trim($customer['name'] ?? '');
        $studentId = trim($customer['studentId'] ?? '');
        $orderType = trim($customer['orderType'] ?? 'dine-in');
        $payment   = trim($customer['payment'] ?? 'cash');
        $notes     = trim($customer['notes'] ?? '');

        if ($name === '' || $studentId === '' || empty($items)) {
            return ['ok' => false, 'error' => 'Invalid order data'];
        }

        // Build normalized items with server-side prices
        $normalized = [];
        $total = 0.0;

        foreach ($items as $it) {
            $id  = (string)($it['id'] ?? '');
            $qty = (int)($it['qty'] ?? 0);
            if ($id === '' || $qty < 1) continue;

            $menuItem = $this->menu->find($id);
            if (!$menuItem || !$menuItem['active']) {
                return ['ok' => false, 'error' => "Unknown or inactive item: $id"];
            }

            // Check stock before we start the transaction
            if ($this->inventory->getStock($id) < $qty) {
                return ['ok' => false, 'error' => "Not enough stock for {$menuItem['name']}"];
            }

            $price = (float)$menuItem['price'];
            $normalized[] = [
                'id'    => $id,
                'name'  => $menuItem['name'],
                'price' => $price,
                'qty'   => $qty,
            ];
            $total += $price * $qty;
        }

        if (empty($normalized)) {
            return ['ok' => false, 'error' => 'No valid items'];
        }

        $this->db->beginTransaction();
        try {
            // Get next order number
            $seq = $this->db->query('SELECT last FROM order_sequence WHERE id = 1 FOR UPDATE')->fetch();
            $nextNum = ((int)($seq['last'] ?? 1000)) + 1;
            $this->db->prepare('UPDATE order_sequence SET last = ? WHERE id = 1')
                     ->execute([$nextNum]);

            // Insert order header
            $stmt = $this->db->prepare(
                'INSERT INTO orders
                   (order_number, student_name, student_id, order_type, payment, status, total, notes)
                 VALUES
                   (?, ?, ?, ?, ?, \'awaiting-payment\', ?, ?)'
            );
            $stmt->execute([
                (string)$nextNum,
                $name,
                $studentId,
                $orderType,
                $payment,
                $total,
                $notes,
            ]);
            $orderId = (int)$this->db->lastInsertId();

            // Insert line items + decrement stock
            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, name, price, qty)
                 VALUES (?, ?, ?, ?, ?)'
            );

            foreach ($normalized as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['name'],
                    $item['price'],
                    $item['qty'],
                ]);

                if (!$this->inventory->decrement($item['id'], $item['qty'])) {
                    throw new RuntimeException("Stock race for {$item['id']}");
                }
            }

            $this->db->commit();
            return ['ok' => true, 'id' => (string)$nextNum, 'total' => $total];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => 'Could not place order: ' . $e->getMessage()];
        }
    }

    public function all(?string $status = null): array
    {
        $sql = 'SELECT o.*,
                       (SELECT JSON_ARRAYAGG(
                            JSON_OBJECT(
                                \'id\', oi.menu_item_id,
                                \'name\', oi.name,
                                \'price\', oi.price,
                                \'qty\', oi.qty
                            )
                        ) FROM order_items oi WHERE oi.order_id = o.id) AS items_json
                FROM orders o';
        $params = [];
        if ($status && $status !== 'all') {
            $sql .= ' WHERE o.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY o.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id'         => $row['order_number'],
                'name'       => $row['student_name'],
                'studentId'  => $row['student_id'],
                'orderType'  => $row['order_type'],
                'payment'    => $row['payment'],
                'status'     => $row['status'],
                'total'      => (float)$row['total'],
                'notes'      => $row['notes'],
                'created_at' => $row['created_at'],
                'date'       => $row['created_at'],
                'items'      => $row['items_json'] ? json_decode($row['items_json'], true) : [],
            ];
        }
        return $result;
    }

    public function updateStatus(string $orderNumber, string $newStatus): array
    {
        $allowed = ['awaiting-payment', 'preparing', 'ready', 'completed', 'denied'];
        if (!in_array($newStatus, $allowed, true)) {
            return ['ok' => false, 'error' => 'Invalid status'];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT id, status FROM orders WHERE order_number = ? FOR UPDATE'
            );
            $stmt->execute([$orderNumber]);
            $order = $stmt->fetch();
            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Order not found'];
            }

            $oldStatus = $order['status'];

            // Restore stock only when moving to denied
            if ($newStatus === 'denied' && $oldStatus !== 'denied') {
                $items = $this->db->prepare(
                    'SELECT menu_item_id, qty FROM order_items WHERE order_id = ?'
                );
                $items->execute([$order['id']]);
                while ($item = $items->fetch()) {
                    $this->inventory->restore($item['menu_item_id'], (int)$item['qty']);
                }
            }

            $upd = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $upd->execute([$newStatus, $order['id']]);

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
