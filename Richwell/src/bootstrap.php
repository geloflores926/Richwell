<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

// Always load AuthService (works with both modes)
require_once __DIR__ . '/AuthService.php';

function using_mysql(): bool
{
    return defined('USE_MYSQL') && USE_MYSQL === true;
}

if (using_mysql()) {
    // ---------- MySQL mode ----------
    require_once __DIR__ . '/Database.php';
    require_once __DIR__ . '/MenuRepositoryMySQL.php';
    require_once __DIR__ . '/InventoryRepositoryMySQL.php';
    require_once __DIR__ . '/OrderServiceMySQL.php';

    function app_menu()
    {
        static $repo = null;
        if ($repo === null) {
            $repo = new MenuRepositoryMySQL();
        }
        return $repo;
    }

    function app_inventory()
    {
        static $repo = null;
        if ($repo === null) {
            $repo = new InventoryRepositoryMySQL();
        }
        return $repo;
    }

    function app_orders()
    {
        static $svc = null;
        if ($svc === null) {
            $svc = new OrderServiceMySQL();
        }
        return $svc;
    }
} else {
    // ---------- Original JSON mode (works immediately) ----------
    require_once __DIR__ . '/JsonStore.php';
    require_once __DIR__ . '/MenuRepository.php';
    require_once __DIR__ . '/InventoryRepository.php';
    require_once __DIR__ . '/OrderService.php';

    function app_store(): JsonStore
    {
        static $store = null;
        if ($store === null) {
            $store = new JsonStore(BASE_PATH);
        }
        return $store;
    }

    function app_menu(): MenuRepository
    {
        static $repo = null;
        if ($repo === null) {
            $repo = new MenuRepository(app_store());
        }
        return $repo;
    }

    function app_inventory(): InventoryRepository
    {
        static $repo = null;
        if ($repo === null) {
            $repo = new InventoryRepository(app_store(), app_menu());
        }
        return $repo;
    }

    function app_orders(): OrderService
    {
        static $svc = null;
        if ($svc === null) {
            $svc = new OrderService(app_store(), app_menu(), app_inventory());
        }
        return $svc;
    }
}

function app_auth(): AuthService
{
    static $auth = null;
    if ($auth === null) {
        $auth = new AuthService();
    }
    return $auth;
}
