<?php
/**
 * Copy this file to  config.local.php  and fill in YOUR values.
 * config.local.php is ignored by git, so your password is never uploaded to GitHub.
 */
return [
    'debug'     => false,
    'demo_mode' => true,      // set to false before real use
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'university_db',
        'user' => 'root',
        'pass' => 'PUT-YOUR-MYSQL-PASSWORD-HERE',
    ],
];
