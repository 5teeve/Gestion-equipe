<?php

/*
 * FlightPHP Framework
 * @copyright   Copyright (c) 2024, Mike Cao <mike@mikecao.com>, n0nag0n <n0nag0n@sky-9.com>
 * @license     MIT, http://flightphp.com/license
                                                                  .____   __ _
     __o__   _______ _ _  _                                     /     /
     \    ~\                                                  /      /
       \     '\                                         ..../      .'
        . ' ' . ~\                                      ' /       /
       .  _    .  ~ \  .+~\~ ~ ' ' " " ' ' ~ - - - - - -''_      /
      .  <#  .  - - -/' . ' \  __                          '~ - \
       .. -           ~-.._ / |__|  ( )  ( )  ( )  0  o    _ _    ~ .
     .-'                                               .- ~    '-.    -.
    <                      . ~ ' ' .             . - ~             ~ -.__~_. _ _
      ~- .       N121PP  .          . . . . ,- ~
            ' ~ - - - - =.   <#>    .         \.._
                        .     ~      ____ _ .. ..  .- .
                         .         '        ~ -.        ~ -.
                           ' . . '               ~ - .       ~-.
                                                       ~ - .      ~ .
                                                              ~ -...0..~. ____
   Cessna 402  (Wings)
   by Dick Williams, rjw1@tyrell.net
*/
$ds = DIRECTORY_SEPARATOR;
$projectRoot = dirname(__DIR__);

require $projectRoot . $ds . 'vendor' . $ds . 'autoload.php';

Dotenv\Dotenv::createImmutable($projectRoot)->safeLoad();

$appSecret = $_ENV['APP_SECRET'] ?? $_SERVER['APP_SECRET'] ?? getenv('APP_SECRET');
if (!is_string($appSecret) || trim($appSecret) === '') {
    throw new RuntimeException('APP_SECRET must be set to a non-empty value.');
}

$sessionLifetime = filter_var($_ENV['SESSION_LIFETIME'] ?? 0, FILTER_VALIDATE_INT);
if ($sessionLifetime === false || $sessionLifetime < 0) {
    throw new RuntimeException('SESSION_LIFETIME must be a non-negative integer.');
}

session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

$dbPath = $_ENV['DB_PATH'] ?? $_ENV['DB_SQLITE_PATH'] ?? $projectRoot . $ds . 'database.sqlite';
if (!is_string($dbPath) || trim($dbPath) === '') {
    throw new RuntimeException('DB_PATH must be set to a non-empty SQLite database path.');
}

if ($dbPath[0] !== $ds && preg_match('/^[A-Za-z]:[\\\\\/]/', $dbPath) !== 1) {
    $dbPath = $projectRoot . $ds . $dbPath;
}

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

Flight::register('user', \App\Models\User::class, [$pdo]);

require $projectRoot . $ds . 'app' . $ds . 'config' . $ds . 'bootstrap.php';
