# MiniPOS

MiniPOS is a web-based Point of Sale (POS) and inventory management system built with PHP and MySQL for small retail shops. It handles product billing, cart totals in LKR (Rs.), stock tracking, and printable receipts from a standard web browser. The project runs locally on XAMPP with a MySQL database backend.

## Features

- POS terminal with product search by ID or name and category filtering (All, Beverages, Snacks).
- Real-time stock deduction on checkout using MySQL transactions and row locking to prevent overselling.
- 80mm thermal receipt preview and print layout using CSS `@media print`.
- Inventory management view to track stock levels and add new products to MySQL with local image support.
- Dashboard with Chart.js charts for sales traffic and category breakdown.
- Session-based user registration and login using `password_hash()`, `password_verify()`, and prepared statements.

## Tech Stack

- HTML5
- Tailwind CSS
- JavaScript (ES6 / Fetch API)
- Chart.js
- PHP
- MySQL
- XAMPP

## Screenshots

Login Page
![Login Page](screenshots/login.png)

Dashboard
![Dashboard](screenshots/dashboard.png)

POS Terminal
![POS Terminal](screenshots/pos-terminal.jpg)

Inventory Management
![Inventory Management](screenshots/inventory.png)

## Demo & Documentation

- [Project Report (PDF)](docs/MiniPOS_Project_Report.pdf)
- [Project Presentation](docs/MiniPOS_Presentation.pptx)
- [System Demo Video](docs/MiniPOS_Demo.mp4)

## Local Setup (XAMPP)

1. Clone or copy this repository into your XAMPP `htdocs` directory (for example, `C:\xampp\htdocs\New_POS`).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to the **Import** tab, and import `database.sql` to create the `minipos_db` database, tables, and sample products.
4. Check `api/db_connect.php` and verify the database settings match your local MySQL setup (`localhost`, user `root`, empty password `""`, database `minipos_db`).
5. Open `http://localhost/New_POS/` in your browser.

Default demo login seeded in `database.sql`:

- Username: `admin` (or email `admin@minipos.lk`)
- Password: `admin123`

You can also create a new account using the Register link on `login.php`.

## Author

Sadeesh Perera (K.S.K.Y. Perera)
BICT (Hons) Undergraduate, University of Kelaniya
