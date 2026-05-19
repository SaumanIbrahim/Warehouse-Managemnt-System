Updated WMS package notes:

1. Database file paths fixed:
   - index.php and register.php now use config/db.php.
   - includes/db.php was added for compatibility.

2. Login/register improved:
   - Modern login UI.
   - Create Account link added.
   - register.php validates username/password and creates staff accounts.

3. Users page added:
   - Admin-only users.php page lists username, role, and created date.

4. Barcode scanner removed from Orders:
   - Removed Quagga/html5-qrcode references from the header.
   - orders.php now uses SKU display only, no scanner.

Default setup:
- Database name in config/db.php is wms_db.
- Run setup.php once if the database/tables do not exist.
- Default admin from setup.php: admin / admin123
