-- Richwell Canteen - Seed Data
USE campus_bites;

-- Staff accounts (passwords: manager123, staff1123, staff2123)
INSERT INTO users (username, password, role, label) VALUES
('manager', '$2y$10$1haH4nmabz8qeu1F3mbuuuwQ/pvP/cj8DF1ZZnkAzcQ.sy9GKVQBy', 'manager', 'Manager'),
('staff1',  '$2y$10$wOMCrK6rioVAm41aIcZNFutiI9Dle/WrS1N6QhFzySkh/QSuDwoba', 'staff',   'Staff 1'),
('staff2',  '$2y$10$rq/HSrN/dIz1RXWdx248Juq4Vy5fbhmHaflC3.Um2gOJOTpdXL1sG', 'staff',   'Staff 2')
ON DUPLICATE KEY UPDATE password = VALUES(password);

-- Menu items
INSERT INTO menu_items (id, name, description, price, image, category, tags, active) VALUES
('egg-rice',      'Egg with Rice',      'Fried egg served with steamed rice.',     40.00, 'images/products/egg-rice.jpg',      'meals',         '["popular"]', 1),
('siomai-rice',   'Siomai with Rice',   'Siomai served with steamed rice.',       50.00, 'images/products/siomai-rice.jpg',   'meals',         '["popular"]', 1),
('skyflakes',     'Skyflakes',          'Classic Filipino cracker biscuits.',     15.00, 'images/products/skyflakes.jpg',     'biscuits',      '[]',          1),
('fita',          'Fita',               'Salty round biscuit snack.',             12.00, 'images/products/fita.jpg',          'biscuits',      '[]',          1),
('bottled-water', 'Bottled Water',      'Purified drinking water.',               20.00, 'images/products/bottled-water.jpg', 'drinks',        '[]',          1),
('pepsi',         'Pepsi',              'Chilled Pepsi cola.',                    30.00, 'images/products/pepsi.jpg',         'drinks',        '["popular"]', 1),
('mountain-dew',  'Mountain Dew',       'Chilled Mountain Dew.',                  30.00, 'images/products/mountain-dew.jpg',  'drinks',        '[]',          1),
('chippy',        'Chippy',             'Crunchy corn chips.',                    18.00, 'images/products/chippy.jpg',        'chips',         '[]',          1),
('chicharon',     'Chicharon',          'Crispy pork crackling.',                 30.00, 'images/products/chicharon.jpg',     'chips',         '[]',          1),
('ice-cream-cups','Ice Cream Cups',     'Creamy ice cream in a cup.',             35.00, 'images/products/ice-cream-cups.jpg','ice-cream',     '["popular"]', 1),
('popsicles',     'Popsicles',          'Frozen popsicle treats.',                20.00, 'images/products/popsicles.jpg',     'ice-cream',     '[]',          1),
('ballpen',       'Ballpen',            'Standard blue or black ballpen.',        10.00, 'images/products/ballpen.jpg',       'school-supply', '[]',          1),
('notebook',      'Notebook',           '80-leaf ruled notebook.',                25.00, 'images/products/notebook.jpg',      'school-supply', '[]',          1),
('pandesal',      'Pandesal',           'Soft Filipino bread rolls.',              8.00, 'images/products/pandesal.jpg',      'bread',         '["popular"]', 1),
('ensaymada',     'Ensaymada',          'Sweet soft bread with cheese.',          20.00, 'images/products/ensaymada.jpg',     'bread',         '[]',          1)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  description = VALUES(description),
  price = VALUES(price),
  image = VALUES(image),
  category = VALUES(category),
  tags = VALUES(tags),
  active = VALUES(active);

-- Inventory (starting stock)
INSERT INTO inventory (menu_item_id, stock) VALUES
('egg-rice', 50), ('siomai-rice', 50), ('skyflakes', 50), ('fita', 50),
('bottled-water', 50), ('pepsi', 50), ('mountain-dew', 50), ('chippy', 50),
('chicharon', 50), ('ice-cream-cups', 50), ('popsicles', 50),
('ballpen', 50), ('notebook', 50), ('pandesal', 50), ('ensaymada', 50)
ON DUPLICATE KEY UPDATE stock = VALUES(stock);
