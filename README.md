# PizzaHub

A pizza ordering website made with PHP and MySQL.

**Live site:** https://mauwie-pizzahub.alwaysdata.net

## Features

- Browse and search the menu, choose a size, crust and toppings, and add pizzas to a cart
- Create an account, log in, and place cash-on-delivery orders
- See your past orders and save your delivery details
- Admin pages to add, edit and delete pizzas, upload pizza photos, and update orders
- A team dashboard with sales, best sellers, every order in one table, and a CSV download

## Set it up

You need PHP 8.1 or newer and MySQL or MariaDB. The site must be at the top of its web address, not in a subfolder.

1. Create a database named `pizzahub` and import `database/pizzahub.sql`.
2. Copy `config/database.example.php` to `config/database.php` and put in your database settings.
3. Open the site and create an account.
4. To make that account an admin, run this in phpMyAdmin with your own username:

   ```sql
   UPDATE users SET role = 'admin' WHERE username = 'your_username';
   ```

## Credits

- Icons: [Phosphor Icons](https://phosphoricons.com), MIT License
- Font: [Archivo](https://fonts.google.com/specimen/Archivo), SIL Open Font License
- Photos: [brick oven](https://www.rawpixel.com/image/5901766/photo-image-public-domain-fire-pizza) and [pepperoni pizza](https://www.rawpixel.com/image/5914811/image-public-domain-fire-food), public domain (CC0)
