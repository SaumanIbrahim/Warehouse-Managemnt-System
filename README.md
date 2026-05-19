# Warehouse Management System (WMS)
## Quick setup
1. Place these files in your Apache/PHP document root.
2. Edit `config/db.php` with your DB credentials.
3. Create a MySQL database and import `create_tables.sql`.
   - The SQL file contains a placeholder for the admin password: replace `{PASSWORD_PLACEHOLDER}`
     with the result of `php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"`.
4. Ensure `assets/` is readable by webserver.
5. Open the site in browser and login with seeded admin account.

## Notes
- Uses MySQLi and prepared statements.
- Basic password reset implemented (manual). For production, replace with email token flow.
- Role-based checks enforced server-side and hinted client-side.
- Barcode scanning uses QuaggaJS (requires HTTPS or localhost).
- CSV import expects lines: name,sku,price,stock,low_threshold
