<?php
use App\Database;

define('DB_HOST', ENV['DB_HOST']);
define('DB_NAME', ENV['DB_NAME']);
define('DB_USER', ENV['DB_USER']);
define('DB_PASSWORD', ENV['DB_PASSWORD']);

Database::singleton()->connect(DB_HOST, DB_NAME, DB_USER, DB_PASSWORD);
