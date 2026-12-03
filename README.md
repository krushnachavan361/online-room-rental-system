# Kiraya - Online Room Rental System (Core PHP + MySQL + Bootstrap 5)

## Run on XAMPP (Windows / macOS / Linux)
1. Install XAMPP (PHP 8.1 or newer) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `room-rental` folder into XAMPP's web root:
   - Windows: `C:\xampp\htdocs\room-rental`
   - macOS:   `/Applications/XAMPP/htdocs/room-rental`
   - Linux:   `/opt/lampp/htdocs/room-rental`
3. Import the database (choose one):
   - phpMyAdmin: open http://localhost/phpmyadmin > Import > choose `database.sql` > Go
   - Command line (Windows): `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\room-rental\database.sql`
   - Command line (Linux/macOS): `/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/room-rental/database.sql`
4. Open http://localhost/room-rental/
5. (Linux/macOS only) make the upload folder writable: `chmod -R 775 uploads`

If you use a different folder name, change `BASE_URL` in `config/config.php`.
If your MySQL root has a password, set `DB_PASS` in `config/config.php`.

## Demo accounts (from database.sql)
| Role   | Email               | Password  |
|--------|---------------------|-----------|
| Admin  | admin@kiraya.test   | Admin@123 |
| Owner  | owner@kiraya.test   | Owner@123 |
| Tenant | user@kiraya.test    | User@123  |

Change the admin password after the first login (Admin > Account).
Pick the matching account type (Tenant / Owner / Admin) on the sign-in page.

## Optional PHP settings (php.ini) for photo uploads
`upload_max_filesize = 20M`, `post_max_size = 40M`, `max_file_uploads = 20`, and make sure
`extension=fileinfo` and `extension=mbstring` are enabled (they are by default in XAMPP).
