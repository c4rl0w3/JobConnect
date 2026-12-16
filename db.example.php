<?php
// Copy this file to config/db.php and fill in the values from your hosting panel.
// config/db.php is listed in .gitignore. Never commit it.
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'your_db_name');
define('BASE_URL', '');   // e.g. '/jobconnect/' if deployed in a subfolder

// Google Maps key. Restrict it by HTTP referrer to your own site in Google Cloud Console.
define('GOOGLE_MAPS_API_KEY', 'your_google_maps_key');

date_default_timezone_set('Asia/Manila');
// Keep the connection code from your private config/db.php below this line.
