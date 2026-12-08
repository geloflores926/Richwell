<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class InventoryRepositoryMySQL
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getStock(string $menuItemId): int
    {
        $stmt = $this->db->prepare('SELECT stock FROM inventory WHERE menu_item_id = ?');
        $stmt->execute([$menuItemId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['stock'] : 0;
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT menu_item_id, stock FROM inventory');
        $map = [];
        while ($row = $stmt->fetch()) {
            $map[$row['menu_item_id']] = (int) $row['stock'];
        }
        return $map;
    }

    public function setStock(string $menuItemId, int $qty): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO inventory (menu_item_id, stock) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE stock = VALUES(stock)'
        );
        return $stmt->execute([$menuItemId, max(0, $qty)]);
    }

    public function decrement(string $menuItemId, int $qty): bool
    {
        if ($qty < 1) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT stock FROM inventory WHERE menu_item_id = ? FOR UPDATE'
            );
            $stmt->execute([$menuItemId]);
            $row = $stmt->fetch();

            if (!$row || (int)$row['stock'] < $qty) {
                $this->db->rollBack();
                return false;
            }

            $upd = $this->db->prepare(
                'UPDATE inventory SET stock = stock - ? WHERE menu_item_id = ?'
            );
            $upd->execute([$qty, $menuItemId]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function restore(string $menuItemId, int $qty): bool
    {
        if ($qty < 1) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE inventory SET stock = stock + ? WHERE menu_item_id = ?'
        );
        return $stmt->execute([$qty, $menuItemId]);
    }
}
