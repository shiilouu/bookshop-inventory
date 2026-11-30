Bookshop Inventory System

Database Setup Guide

1. Requirements

Before setting up the database, make sure you have installed:

- XAMPP
- Apache
- MySQL / MariaDB
- Web browser
- Visual Studio Code

2. Start XAMPP

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.
4. Make sure both services are running.

3. Create the Database

1. Open your browser.

2. Visit "http://localhost/phpmyadmin".

3. Click New on the left sidebar.

4. Enter the database name:
   
   "bookshop_inventory"

5. Select "utf8mb4_unicode_ci" as the collation.

6. Click Create.

4. Import the Database Schema

1. Select the "bookshop_inventory" database.
2. Click the Import tab.
3. Click Choose File.
4. Select the project's "database/schema.sql" file.
5. Click Import or Go.
6. Wait for the import to finish.
7. Check whether all database tables were successfully created.

5. Configure Database Connection

1. Open the project's "config" folder.
2. Find "config.local.example.php".
3. Copy the file.
4. Rename the copied file to "config.local.php".
5. If using the default XAMPP configuration, no changes may be necessary.

Keep database credentials private. Never upload passwords or private database credentials to GitHub.

6. Verify Database Connection

1. Make sure Apache and MySQL are running.
2. Open the Bookshop Inventory System in your local development environment.
3. Check whether the PHP application can connect to the database.
4. Test the login and other database-dependent features once they are implemented.

7. Troubleshooting

Problem: Cannot connect to MySQL

- Check whether MySQL is running in XAMPP.
- Verify the database host, username, and password.

Problem: Database does not exist

- Make sure you created "bookshop_inventory" in phpMyAdmin.

Problem: Tables are missing

- Import "schema.sql" again.
- Check for SQL errors during import.

Problem: Access denied

- Verify the credentials in "config.local.php".

8. Database Information

Item| Value
Database Name| bookshop_inventory
Database Server| localhost
DBMS| MySQL / MariaDB
Default Username| root
Default Password| (blank, default XAMPP setup)
Character Set| utf8mb4
Collation| utf8mb4_unicode_ci

---

Project: Bookshop Inventory System
Course: Web Development and Database Administration
Database Administrator: Neo Penaflor
