<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class MenuRepositoryMySQL
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(bool $onlyActive = true): array
    {
        $sql = 'SELECT id, name, description, price, image, category, tags, active
                FROM menu_items';
        if ($onlyActive) {
            $sql .= ' WHERE active = 1';
        }
        $sql .= ' ORDER BY category, name';

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        // Normalize tags JSON → array
        foreach ($rows as &$row) {
            $row['price']  = (float) $row['price'];
            $row['active'] = (int) $row['active'];
            $row['tags']   = $row['tags'] ? json_decode($row['tags'], true) : [];
        }
        return $rows;
    }

    public function find(string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, description, price, image, category, tags, active
             FROM menu_items WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['price']  = (float) $row['price'];
        $row['active'] = (int) $row['active'];
        $row['tags']   = $row['tags'] ? json_decode($row['tags'], true) : [];
        return $row;
    }

    public function save(array $item): bool
    {
        $sql = 'INSERT INTO menu_items
                  (id, name, description, price, image, category, tags, active)
                VALUES
                  (:id, :name, :description, :price, :image, :category, :tags, :active)
                ON DUPLICATE KEY UPDATE
                  name = VALUES(name),
                  description = VALUES(description),
                  price = VALUES(price),
                  image = VALUES(image),
                  category = VALUES(category),
                  tags = VALUES(tags),
                  active = VALUES(active)';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'          => $item['id'],
            ':name'        => $item['name'],
            ':description' => $item['description'] ?? '',
            ':price'       => $item['price'],
            ':image'       => $item['image'] ?? null,
            ':category'    => $item['category'],
            ':tags'        => json_encode($item['tags'] ?? []),
            ':active'      => $item['active'] ?? 1,
        ]);
    }

    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM menu_items WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function setActive(string $id, bool $active): bool
    {
        $stmt = $this->db->prepare('UPDATE menu_items SET active = ? WHERE id = ?');
        return $stmt->execute([$active ? 1 : 0, $id]);
    }
}
