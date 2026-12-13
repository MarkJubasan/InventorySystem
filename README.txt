INVENTORY SYSTEM 

1. Back up your existing database first.
2. Copy this folder to C:\xampp\htdocs\inventorysystem
3. Start Apache and MySQL in XAMPP.
4. Import database/inventory.sql using http://localhost/phpmyadmin (fresh database schema).
5. Check config.php database credentials.
6. Open http://localhost/inventorysystem/ or /auth.html.

AUTHENTICATION / ACCESS
- Sign up and login are on auth.html, separate from the dashboard.
- Dashboard is index.php and checks the PHP session before rendering.
- Unauthenticated users are redirected to auth.html.
- Inventory API requires login and scopes every product query by user_id.
- Logout destroys the session and redirects to auth.html.

If you already have product data, back up and migrate it before importing the new schema.
