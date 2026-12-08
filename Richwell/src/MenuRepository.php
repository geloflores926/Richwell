<?php

declare(strict_types=1);

require_once __DIR__ . '/JsonStore.php';
require_once dirname(__DIR__) . '/config.php';

class MenuRepository
{
    private JsonStore $store;

    public function __construct(JsonStore $store)
    {
        $this->store = $store;
    }

    public function all(bool $includeInactive = false): array
    {
        $items = $this->store->read('menu.json', null);

        if (!is_array($items) || count($items) === 0) {
            $items = $this->seedFromDefaults();
        }

        if (!$includeInactive) {
            $items = array_values(array_filter(
                $items,
                fn(array $item): bool => (int) ($item['active'] ?? 1) === 1
            ));
        }

        return $items;
    }

    public function find(string $id): ?array
    {
        foreach ($this->all(true) as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public function save(array $items): bool
    {
        return $this->store->write('menu.json', array_values($items));
    }

    public function update(string $id, array $fields): bool
    {
        $items = $this->all(true);
        $found = false;
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $id) {
                $item  = array_merge($item, $fields);
                $found = true;
                break;
            }
        }
        unset($item);
        return $found ? $this->save($items) : false;
    }

    public function create(array $item): bool
    {
        $items   = $this->all(true);
        $items[] = $item;
        return $this->save($items);
    }

    public function delete(string $id): bool
    {
        $items = array_values(array_filter(
            $this->all(true),
            fn(array $i): bool => ($i['id'] ?? '') !== $id
        ));
        return $this->save($items);
    }

    private function seedFromDefaults(): array
    {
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
        $this->store->write('menu.json', $items);
        return $items;
    }
}
