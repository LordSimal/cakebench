<?php
declare(strict_types=1);

use Cake\Cache\Engine\FileEngine;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Log\Engine\FileLog;
use Cake\Mailer\Transport\DebugTransport;

return [
    'debug' => false,
    'App' => [
        'namespace' => 'App',
        'encoding' => 'UTF-8',
        'defaultLocale' => 'en_US',
        'defaultTimezone' => 'UTC',
        'base' => false,
        'dir' => 'src',
        'webroot' => 'webroot',
        'wwwRoot' => WWW_ROOT,
        'fullBaseUrl' => 'http://localhost',
        'imageBaseUrl' => 'img/',
        'cssBaseUrl' => 'css/',
        'jsBaseUrl' => 'js/',
        'paths' => [
            'plugins' => [ROOT . DS . 'plugins' . DS],
            'templates' => [ROOT . DS . 'templates' . DS],
            'locales' => [RESOURCES . 'locales' . DS],
        ],
    ],
    'Security' => ['salt' => 'cakebench-cakebench-cakebench-cakebench-cakebench'],
    'Asset' => [],
    'Cache' => [
        'default' => ['className' => FileEngine::class, 'path' => CACHE],
        '_cake_translations_' => [
            'className' => FileEngine::class,
            'prefix' => 'app_cake_translations_',
            'path' => CACHE . 'persistent' . DS,
            'serialize' => true,
            'duration' => '+1 years',
        ],
        '_cake_model_' => [
            'className' => FileEngine::class,
            'prefix' => 'app_cake_model_',
            'path' => CACHE . 'models' . DS,
            'serialize' => true,
            'duration' => '+1 years',
        ],
    ],
    'Error' => [
        'errorLevel' => E_ALL & ~E_USER_DEPRECATED,
        'skipLog' => [],
        'log' => true,
        'trace' => true,
        'ignoredDeprecationPaths' => [],
    ],
    'EmailTransport' => ['default' => ['className' => DebugTransport::class]],
    'Email' => ['default' => ['transport' => 'default', 'from' => 'you@example.com', 'charset' => 'utf-8']],
    'Datasources' => [
        'default' => [
            'className' => Connection::class,
            'driver' => Sqlite::class,
            'database' => getenv('BENCH_DB') ?: TMP . 'bench.sqlite',
            'username' => '',
            'password' => '',
            'encoding' => 'utf8',
            'timezone' => 'UTC',
            'cacheMetadata' => true,
            'quoteIdentifiers' => false,
            // The database itself should cost as little as possible.
            'init' => ['PRAGMA synchronous = OFF', 'PRAGMA journal_mode = MEMORY'],
        ],
    ],
    'Log' => [
        'debug' => ['className' => FileLog::class, 'path' => LOGS, 'file' => 'debug', 'scopes' => null, 'levels' => ['notice', 'info', 'debug']],
        'error' => ['className' => FileLog::class, 'path' => LOGS, 'file' => getenv('BENCH_LOG') ?: 'error', 'scopes' => null, 'levels' => ['warning', 'error', 'critical', 'alert', 'emergency']],
    ],
    'Session' => ['defaults' => 'php'],
];
