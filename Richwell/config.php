<?php

declare(strict_types=1);

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php'; // server-only overrides (not committed to GitHub)
}
if (!defined('USE_MYSQL')) define('USE_MYSQL', false);

if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', '3306');
if (!defined('DB_NAME')) define('DB_NAME', 'campus_bites');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');          // put your password here
define('DB_CHARSET', 'utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly'  => true,
        'samesite'  => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Richwell Canteen');

define('BASE_PATH', __DIR__);

const STAFF_ACCOUNTS = [
    'manager' => [
        'password' => '$2y$10$1haH4nmabz8qeu1F3mbuuuwQ/pvP/cj8DF1ZZnkAzcQ.sy9GKVQBy',
        'role'     => 'manager',
        'label'    => 'Manager',
    ],
    'staff1'  => [
        'password' => '$2y$10$wOMCrK6rioVAm41aIcZNFutiI9Dle/WrS1N6QhFzySkh/QSuDwoba',
        'role'     => 'staff',
        'label'    => 'Staff 1',
    ],
    'staff2'  => [
        'password' => '$2y$10$rq/HSrN/dIz1RXWdx248Juq4Vy5fbhmHaflC3.Um2gOJOTpdXL1sG',
        'role'     => 'staff',
        'label'    => 'Staff 2',
    ],
];

const DEFAULT_MENU = [
    ['id' => 'egg-rice',      'name' => 'Egg with Rice',      'description' => 'Fried egg served with steamed rice.', 'price' => 40, 'emoji' => '', 'image' => 'images/products/egg-rice.jpg', 'category' => 'meals',         'tags' => '["popular"]', 'active' => 1],
    ['id' => 'siomai-rice',   'name' => 'Siomai with Rice',   'description' => 'Siomai served with steamed rice.',   'price' => 50, 'emoji' => '', 'image' => 'images/products/siomai-rice.jpg', 'category' => 'meals',         'tags' => '["popular"]', 'active' => 1],
    ['id' => 'skyflakes',     'name' => 'Skyflakes',          'description' => 'Classic Filipino cracker biscuits.', 'price' => 15, 'emoji' => '', 'image' => 'images/products/skyflakes.jpg', 'category' => 'biscuits',      'tags' => '[]',          'active' => 1],
    ['id' => 'fita',          'name' => 'Fita',               'description' => 'Salty round biscuit snack.',         'price' => 12, 'emoji' => '', 'image' => 'images/products/fita.jpg', 'category' => 'biscuits',      'tags' => '[]',          'active' => 1],
    ['id' => 'bottled-water', 'name' => 'Bottled Water',      'description' => 'Purified drinking water.',           'price' => 20, 'emoji' => '', 'image' => 'images/products/bottled-water.jpg', 'category' => 'drinks',        'tags' => '[]',          'active' => 1],
    ['id' => 'pepsi',         'name' => 'Pepsi',              'description' => 'Chilled Pepsi cola.',                'price' => 30, 'emoji' => '', 'image' => 'images/products/pepsi.jpg', 'category' => 'drinks',        'tags' => '["popular"]', 'active' => 1],
    ['id' => 'mountain-dew',  'name' => 'Mountain Dew',       'description' => 'Chilled Mountain Dew.',              'price' => 30, 'emoji' => '', 'image' => 'images/products/mountain-dew.jpg', 'category' => 'drinks',        'tags' => '[]',          'active' => 1],
    ['id' => 'chippy',        'name' => 'Chippy',             'description' => 'Crunchy corn chips.',                'price' => 18, 'emoji' => '', 'image' => 'images/products/chippy.jpg', 'category' => 'chips',         'tags' => '[]',          'active' => 1],
    ['id' => 'chicharon',     'name' => 'Chicharon',          'description' => 'Crispy pork crackling.',             'price' => 30, 'emoji' => '', 'image' => 'images/products/chicharon.jpg', 'category' => 'chips',         'tags' => '[]',          'active' => 1],
    ['id' => 'ice-cream-cups','name' => 'Ice Cream Cups',     'description' => 'Creamy ice cream in a cup.',         'price' => 35, 'emoji' => '', 'image' => 'images/products/ice-cream-cups.jpg', 'category' => 'ice-cream',     'tags' => '["popular"]', 'active' => 1],
    ['id' => 'popsicles',     'name' => 'Popsicles',          'description' => 'Frozen popsicle treats.',            'price' => 20, 'emoji' => '', 'image' => 'images/products/popsicles.jpg', 'category' => 'ice-cream',     'tags' => '[]',          'active' => 1],
    ['id' => 'ballpen',       'name' => 'Ballpen',            'description' => 'Standard blue or black ballpen.',    'price' => 10, 'emoji' => '', 'image' => 'images/products/ballpen.jpg', 'category' => 'school-supply', 'tags' => '[]',          'active' => 1],
    ['id' => 'notebook',      'name' => 'Notebook',           'description' => '80-leaf ruled notebook.',            'price' => 25, 'emoji' => '', 'image' => 'images/products/notebook.jpg', 'category' => 'school-supply', 'tags' => '[]',          'active' => 1],
    ['id' => 'pandesal',      'name' => 'Pandesal',           'description' => 'Soft Filipino bread rolls.',         'price' => 8,  'emoji' => '', 'image' => 'images/products/pandesal.jpg', 'category' => 'bread',         'tags' => '["popular"]', 'active' => 1],
    ['id' => 'ensaymada',     'name' => 'Ensaymada',          'description' => 'Sweet soft bread with cheese.',      'price' => 20, 'emoji' => '', 'image' => 'images/products/ensaymada.jpg', 'category' => 'bread',         'tags' => '[]',          'active' => 1],
];
