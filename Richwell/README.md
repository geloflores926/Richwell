# Richwell Canteen – Richwell Colleges

**Live URL:** _(paste your deployed link here)_

## Purpose
A cafeteria ordering kiosk for Richwell Colleges. Students browse the menu and place orders; staff manage orders, inventory, menu items and view sales.

## Intended users
- **Students** – `student/menu.html`, `student/cart.html`
- **Staff / Manager** – `staff/login.php` (login required)

## Main features
Menu browsing by category, cart and checkout, automatic stock deduction, order queue with status updates, inventory and menu management, sales report, role-based staff login (manager / staff).

## Technologies
| Technology | Role |
|---|---|
| PHP 8 | Server-side logic, sessions/login, REST-style endpoints in `api/` |
| MySQL (or JSON files) | Stores menu, inventory, orders, users (`schema.sql`, `seed.sql`) |
| HTML / CSS | Pages and responsive layout (`css/styles.css`) |
| JavaScript | Cart, fetching API data, staff dashboards (`js/`) |

## Folders
`api/` endpoints · `src/` services/repositories · `staff/` staff pages · `student/` student pages · `css/ js/ images/` assets · `data/` JSON storage

## Run / deploy
1. Upload all files to a PHP 8+ host (`public_html`/`htdocs`).
2. For MySQL: create a database, import `schema.sql` then `seed.sql`, copy `config.local.example.php` to `config.local.php` and fill in credentials.
3. Without MySQL the app uses JSON files; make `data/` writable.
4. **Change the demo staff passwords** in `config.php` before going live.
