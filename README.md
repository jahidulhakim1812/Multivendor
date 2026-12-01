# MultiShop — Beginner Multi-Vendor E-Commerce (PHP + MySQL)

## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\multivendor-shop`
2. Start **Apache** and **MySQL** in XAMPP
3. Open http://localhost/phpmyadmin -> Import -> choose `database.sql` -> Go
4. Open http://localhost/multivendor-shop

(If you rename the folder, change `BASE` in `config.php`.)

## Default admin
Email: admin@shop.com   Password: password   (change it!)

## How to test
1. Register as a **Vendor** -> log in as admin -> **Approve** the vendor
2. Log in as vendor -> **Add Product** (with image)
3. Register as a **Customer** -> add to cart -> checkout
4. Vendor panel -> Orders -> change status to Shipped / Delivered

## Folder map
config.php          database connection + helper functions
database.sql        all tables + default admin + categories
index.php           product list, search, category filter
product.php         product details
register/login/logout.php
cart.php, checkout.php, my_orders.php   (customer)
vendor/             dashboard, add/edit/delete products, manage orders
admin/              approve vendors, view products and orders
includes/           shared header + footer
assets/style.css    design
uploads/            product images
