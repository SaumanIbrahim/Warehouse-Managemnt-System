FYP upgrades added:

1. Inventory Movement History
- New page: inventory_history.php
- Tracks stock in, order stock out, and manual adjustments.
- Database table auto-created: inventory_movements.

2. Order Status System
- Orders now support pending/completed/cancelled.
- Status can be changed from Orders page.
- Status badges added.

3. Better Dashboard Analytics
- Orders today
- Revenue today
- Monthly revenue
- Low stock count
- Users count
- Top-selling products
- Better low-stock alert panel
- Date shown on dashboard

4. Reports / Exports
- New page: reports.php
- CSV exports:
  - Orders
  - Products
  - Inventory history
- Printable sales report for Save as PDF from browser.

5. Low Stock Alerts
- Dashboard now highlights low stock products more clearly.

Important:
- The system auto-upgrades the database when config/db.php loads:
  - Adds orders.status if missing
  - Adds products.supplier_id if missing
  - Creates inventory_movements table if missing
