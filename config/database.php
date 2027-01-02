<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Module Database Connections
    |--------------------------------------------------------------------------
    |
    | A module whose tables live in another database (for example a teammate's
    | PostgreSQL) names that connection here. Empty means the default one.
    |
    */

    'modules' => [
        'company' => env('COMPANY_MODULE_CONNECTION') ?: null,
        'company_supervisor' => env('COMPANY_SUPERVISOR_CONNECTION') ?: null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('SQLSRV_DB_HOST', 'localhost'),
            'port' => env('SQLSRV_DB_PORT', '1433'),
            'database' => env('SQLSRV_DB_DATABASE', 'laravel'),
            'username' => env('SQLSRV_DB_USERNAME', 'root'),
            'password' => env('SQLSRV_DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'encrypt' => env('DB_ENCRYPT', 'yes'),
            'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
            // Return INT/BIT columns as PHP ints (pdo_sqlsrv returns strings by
            // default), so ID comparisons behave the same as in tests (SQLite).
            'options' => extension_loaded('pdo_sqlsrv') ? [
                PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
            ] : [],
        ],

        /*
         * Service databases (Docker, see docker-compose.yml). They are not used
         * until the tables are split; the default connection stays DB_CONNECTION.
         */

        // Identity & Access Service (MySQL)
        'identity' => [
            'driver' => 'mysql',
            'host' => env('DB_IDENTITY_HOST', '127.0.0.1'),
            'port' => env('DB_IDENTITY_PORT', '3307'),
            'database' => env('DB_IDENTITY_DATABASE', 'liconnect_identity'),
            'username' => env('DB_IDENTITY_USERNAME', 'liconnect'),
            'password' => env('DB_IDENTITY_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],

        // Company & Recruitment Service (PostgreSQL)
        'company' => [
            'driver' => 'pgsql',
            'host' => env('DB_COMPANY_HOST', '127.0.0.1'),
            'port' => env('DB_COMPANY_PORT', '5432'),
            'database' => env('DB_COMPANY_DATABASE', 'liconnect_company'),
            'username' => env('DB_COMPANY_USERNAME', 'liconnect'),
            'password' => env('DB_COMPANY_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        // Placement & Monitoring Service (SQL Server)
        'placement' => [
            'driver' => 'sqlsrv',
            'host' => env('DB_PLACEMENT_HOST', '127.0.0.1'),
            'port' => env('DB_PLACEMENT_PORT', '14330'),
            'database' => env('DB_PLACEMENT_DATABASE', 'liconnect_placement'),
            'username' => env('DB_PLACEMENT_USERNAME', 'sa'),
            'password' => env('DB_PLACEMENT_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'encrypt' => 'yes',
            'trust_server_certificate' => env('DB_PLACEMENT_TRUST_SERVER_CERTIFICATE', 'true'),
            'options' => extension_loaded('pdo_sqlsrv') ? [
                PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
            ] : [],
        ],

        // Supervision, Claims & Notification Service (PostgreSQL on Alpine Linux)
        'operations' => [
            'driver' => 'pgsql',
            'host' => env('DB_OPERATIONS_HOST', '127.0.0.1'),
            'port' => env('DB_OPERATIONS_PORT', '5433'),
            'database' => env('DB_OPERATIONS_DATABASE', 'liconnect_operations'),
            'username' => env('DB_OPERATIONS_USERNAME', 'liconnect'),
            'password' => env('DB_OPERATIONS_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        // Company Supervisor module on a teammate's PostgreSQL (over ZeroTier).
        // Used only when COMPANY_SUPERVISOR_CONNECTION=company_supervisor.
        'company_supervisor' => [
            'driver' => 'pgsql',
            'host' => env('DB_COMPANY_SUPERVISOR_HOST', '127.0.0.1'),
            'port' => env('DB_COMPANY_SUPERVISOR_PORT', '5432'),
            'database' => env('DB_COMPANY_SUPERVISOR_DATABASE', 'liconnect_db'),
            'username' => env('DB_COMPANY_SUPERVISOR_USERNAME', ''),
            'password' => env('DB_COMPANY_SUPERVISOR_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        // Company module on a teammate's MariaDB (over ZeroTier). Used only when
        // COMPANY_MODULE_CONNECTION=company_module; "company" above is the Docker PostgreSQL.
        'company_module' => [
            'driver' => 'mariadb',
            'host' => env('DB_COMPANY_MODULE_HOST', '127.0.0.1'),
            'port' => env('DB_COMPANY_MODULE_PORT', '3307'),
            'database' => env('DB_COMPANY_MODULE_DATABASE', 'liconnect'),
            'username' => env('DB_COMPANY_MODULE_USERNAME', ''),
            'password' => env('DB_COMPANY_MODULE_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            // Fail quickly when the teammate's computer is offline.
            'options' => [PDO::ATTR_TIMEOUT => 5],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
