================================================================
  NEXUS MESSENGER — XAMPP Installation & Run Guide
  How to store and run the app from htdocs
================================================================


WHAT IS htdocs?
───────────────
When XAMPP's Apache server starts, it automatically serves web
files from a special root folder called "htdocs":

  Windows  →  C:\xampp\htdocs\
  macOS    →  /Applications/XAMPP/htdocs/
  Linux    →  /opt/lampp/htdocs/

Think of htdocs as the "public_html" of your local server.
Anything you place there becomes reachable at http://localhost/

So if you put your project folder here:
    C:\xampp\htdocs\messenger\

…it becomes reachable at:
    http://localhost/messenger/

That is all there is to it.


================================================================
  REQUIREMENTS
================================================================

  • XAMPP 8.0+ (comes with PHP 8.x and MySQL 8.x)
    Download: https://www.apachefriends.org/download.html
  • A modern browser (Chrome, Edge, or Firefox)
  • No coding knowledge needed — just follow steps below


================================================================
  STEP-BY-STEP: FIRST-TIME SETUP (Windows)
================================================================

STEP 1 — INSTALL XAMPP
  1. Download XAMPP from https://www.apachefriends.org
  2. Run the installer (xampp-windows-x64-*.exe)
  3. Accept all defaults — install to C:\xampp\
  4. When the installer finishes, launch the XAMPP Control Panel


STEP 2 — START THE SERVERS
  In the XAMPP Control Panel you will see a list of modules.
  Click the "Start" button next to both:

    [Start]  Apache      ← This is the web server
    [Start]  MySQL       ← This is the database server

  Both should show a GREEN background with "Running" status.
  If they turn red, see the Troubleshooting section below.

  Test it: open your browser and go to http://localhost/
  You should see the XAMPP welcome page. If you do,
  everything is working.


STEP 3 — COPY THE PROJECT FILES INTO htdocs
  1. Unzip the file you downloaded:  nexus_messenger_xampp.zip
  2. Inside the zip you will find a folder called "messenger"
  3. Copy that ENTIRE "messenger" folder into:
         C:\xampp\htdocs\

  The final structure should look like this:
    C:\xampp\htdocs\
    └── messenger\               ← your project folder
        ├── index.php
        ├── chat.php
        ├── setup.php
        ├── .htaccess
        ├── config\
        │   ├── config.php       ← settings file
        │   └── schema.sql
        ├── api\
        │   ├── auth.php
        │   ├── messages.php
        │   ├── contacts.php
        │   ├── notifications.php
        │   ├── profile.php
        │   └── stats.php
        └── admin\
            └── index.php

  ⚠ Do NOT put the files directly in htdocs\ — they MUST
    be inside the "messenger" subfolder, otherwise the app's
    internal links will all be broken.


STEP 4 — CONFIGURE THE DATABASE CONNECTION
  Open this file in Notepad (or any text editor):
      C:\xampp\htdocs\messenger\config\config.php

  Find these lines near the top:

      define('DB_HOST', 'localhost');
      define('DB_NAME', 'nexus_messenger');
      define('DB_USER', 'root');
      define('DB_PASS', '');

  XAMPP's MySQL starts with user "root" and NO password,
  so the defaults above are almost always correct.
  You usually do not need to change anything here.

  The only line you may need to edit is APP_SUBFOLDER:

      define('APP_SUBFOLDER', 'messenger');

  If you named your folder something other than "messenger"
  (e.g. "chat_app"), change that line to match:

      define('APP_SUBFOLDER', 'chat_app');

  Save the file when done.


STEP 5 — ENABLE .htaccess SUPPORT (one-time XAMPP change)
  XAMPP disables .htaccess processing by default. You need
  to enable it once:

  1. In the XAMPP Control Panel, click "Config" next to Apache
  2. Click "Apache (httpd.conf)" — it opens in Notepad
  3. Press Ctrl+F and search for:  AllowOverride None
  4. You will find a block that looks like this:

       <Directory "C:/xampp/htdocs">
           ...
           AllowOverride None
           ...
       </Directory>

  5. Change "AllowOverride None" to "AllowOverride All"
  6. Save the file (Ctrl+S)
  7. Back in the Control Panel, click "Stop" then "Start" on
     Apache (or click "Restart All Services")

  This lets the .htaccess file inside your project folder
  apply security rules and upload size limits.


STEP 6 — RUN THE SETUP SCRIPT
  Open your browser and go to:

      http://localhost/messenger/setup.php

  This page will:
    ✓ Check your PHP version and extensions
    ✓ Connect to MySQL and create the database automatically
    ✓ Create all 5 tables (users, contacts, messages, files,
      notifications) with indexes
    ✓ Insert 3 demo accounts
    ✓ Create the upload folders

  Everything should show a green ✓ checkmark.
  If anything shows red, follow the on-screen instructions,
  then refresh the page.

  When all checks pass, click:  "🚀 Launch Nexus Messenger"


STEP 7 — DELETE setup.php  ← IMPORTANT
  After a successful launch, delete this file:
      C:\xampp\htdocs\messenger\setup.php

  Right-click it in Windows Explorer → Delete.
  Leaving setup.php accessible is a security risk — anyone
  who finds the URL could reset the database.


STEP 8 — LOG IN AND CHANGE THE ADMIN PASSWORD
  The app opens at:  http://localhost/messenger/

  Three demo accounts are available (all use password: password)

  Email                          Role
  ─────────────────────────────  ──────────
  admin@nexusmessenger.com       Admin (has access to /admin/)
  alice@example.com              Regular user
  bob@example.com                Regular user

  Log in as admin, click your name (bottom-left) to open the
  Profile panel, and change the password immediately.


================================================================
  HOW TO ACCESS THE APP EVERY DAY
================================================================

From this point on, running the app is simple:

  1. Open the XAMPP Control Panel
  2. Click Start next to Apache  (if not already running)
  3. Click Start next to MySQL   (if not already running)
  4. Open your browser
  5. Go to:  http://localhost/messenger/

That is it. You do not need to run setup.php again.
The database and files stay saved between sessions.


ADMIN DASHBOARD (track app usage)
  URL:  http://localhost/messenger/admin/
  Only accessible when logged in as an admin account.
  Shows: total users, online users, messages today,
         files uploaded, storage used, charts, user list.


================================================================
  XAMPP TROUBLESHOOTING
================================================================

PROBLEM: Apache won't start (port 80 conflict)
  Cause: Something else (Skype, IIS, another server) is using
         port 80.
  Fix A: Stop the conflicting program, then start Apache.
  Fix B: Change Apache's port:
         XAMPP Control Panel → Config (Apache) → httpd.conf
         Find: Listen 80
         Change to: Listen 8080
         Also change: ServerName localhost:80  to  :8080
         Restart Apache.
         Then use:  http://localhost:8080/messenger/
         And update config.php:
           define('APP_URL', 'http://localhost:8080/messenger');

PROBLEM: MySQL won't start (port 3306 conflict)
  Cause: Another MySQL instance is running (e.g. WAMP).
  Fix: Stop the other MySQL. In Services (Win+R → services.msc)
       find MySQL and stop it, then start XAMPP MySQL.

PROBLEM: http://localhost shows nothing / "This site can't be reached"
  Fix: Make sure Apache is started in XAMPP Control Panel.
       The status column must say "Running".

PROBLEM: 403 Forbidden when opening the app
  Cause: AllowOverride is still set to None.
  Fix: Complete Step 5 above (edit httpd.conf).

PROBLEM: "Database connection failed" error
  Fix 1: Make sure MySQL is started in the Control Panel.
  Fix 2: Open http://localhost/phpmyadmin — if it loads,
         MySQL is running. Login is root / (blank password).
  Fix 3: If you changed the MySQL root password, update
         DB_PASS in config\config.php to match.

PROBLEM: File upload fails / "Upload failed"
  Fix 1: Re-run setup.php — it creates the upload folders.
  Fix 2: If folders already exist but uploads fail, check that
         C:\xampp\htdocs\messenger\uploads\ is not read-only:
         Right-click → Properties → uncheck "Read-only".
  Fix 3: Increase PHP limits in
         C:\xampp\php\php.ini:
           upload_max_filesize = 12M
           post_max_size       = 13M
         Restart Apache after saving.

PROBLEM: ".htaccess" file is not there / seems hidden
  Windows hides files that start with a dot by default.
  In File Explorer: View → check "Hidden items".
  The .htaccess file should appear.

PROBLEM: Messages don't arrive in real-time
  Normal behaviour — the app uses polling (checks every 3 sec).
  Make sure you are testing with two different browser windows
  or two different browsers (not two tabs in the same window
  with the same account).

PROBLEM: Blank white page with no error
  Fix: Open C:\xampp\php\php.ini, find:
         display_errors = Off
       Change to:
         display_errors = On
       Restart Apache. Reload the page — you will now see
       the actual PHP error message.


================================================================
  MACOS / LINUX PATHS (quick reference)
================================================================

macOS (XAMPP for Mac):
  htdocs:     /Applications/XAMPP/htdocs/
  php.ini:    /Applications/XAMPP/etc/php.ini
  httpd.conf: /Applications/XAMPP/etc/httpd.conf
  Project:    /Applications/XAMPP/htdocs/messenger/
  URL:        http://localhost/messenger/

Linux (LAMPP):
  htdocs:     /opt/lampp/htdocs/
  php.ini:    /opt/lampp/etc/php.ini
  httpd.conf: /opt/lampp/etc/httpd.conf
  Project:    /opt/lampp/htdocs/messenger/
  Start:      sudo /opt/lampp/lampp start
  URL:        http://localhost/messenger/


================================================================
  QUICK REFERENCE URLS
================================================================

  App (login):        http://localhost/messenger/
  Chat (after login): http://localhost/messenger/chat.php
  Admin dashboard:    http://localhost/messenger/admin/
  phpMyAdmin:         http://localhost/phpmyadmin/
  XAMPP welcome:      http://localhost/

================================================================
  Nexus Messenger v1.0 — Built with PHP + MySQL for XAMPP
================================================================
