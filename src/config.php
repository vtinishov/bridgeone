<?php

define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'bridgeone');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'root');

define('API_TOKEN', getenv('HOTELSYNC_TOKEN'));
define('API_BASE_URL', getenv('API_BASE_URL'));

define('HS_USER_LOGIN', getenv('HS_USER_LOGIN'));
define('HS_USER_PASSWORD', getenv('HS_USER_PASSWORD'));
define('HS_PROPERTY_ID', getenv('HS_PROPERTY_ID'));