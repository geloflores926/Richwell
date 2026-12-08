<?php

declare(strict_types=1);

require_once __DIR__ . '/JsonStore.php';
require_once __DIR__ . '/MenuRepository.php';

class InventoryRepository
{
    private JsonStore $store;
    private MenuRepository $menu;

    public function __construct(JsonStore $store, MenuRepository $menu)
    {
        $this->store = $store;
        $this->menu  = $menu;
    }

    public function all(): array
    {
        $inv = $this->store->read('inventory.json', null);
        if (!is_array($inv)) {
            $inv = [];
            foreach ($this->menu->all(true) as $item) {
                $inv[$item['id']] = 50;
            }
            $this->store->write('inventory.json', $inv);
        }
        return $inv;
    }

    public function get(string $id): int
    {
        $inv = $this->all();
        return (int) ($inv[$id] ?? 0);
    }

    public function set(string $id, int $qty): bool
    {
        $inv       = $this->all();
        $inv[$id]  = max(0, $qty);
        return $this->store->write('inventory.json', $inv);
    }

    public function decrementMany(array $idQtyMap): bool
    {
        $result = $this->store->withLock('inventory.json', null, function ($inv) use ($idQtyMap) {
            if (!is_array($inv)) {
                $inv = [];
                foreach ($this->menu->all(true) as $item) {
                    $inv[$item['id']] = 50;
                }
            }
            // Validate stock
            foreach ($idQtyMap as $id => $qty) {
                $have = (int) ($inv[$id] ?? 0);
                if ($have < $qty) {
                    return null; // abort
                }
            }
            // Apply decrements
            foreach ($idQtyMap as $id => $qty) {
                $inv[$id] = (int) ($inv[$id] ?? 0) - $qty;
            }
            return $inv;
        });
        return $result !== null;
    }

    public function restoreMany(array $idQtyMap): bool
    {
        $result = $this->store->withLock('inventory.json', [], function ($inv) use ($idQtyMap) {
            if (!is_array($inv)) {
                $inv = [];
            }
            foreach ($idQtyMap as $id => $qty) {
                $inv[$id] = (int) ($inv[$id] ?? 0) + $qty;
            }
            return $inv;
        });
        return $result !== null;
    }
}
