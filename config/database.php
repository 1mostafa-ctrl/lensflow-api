<?php
// File purpose: configures database connections and settings for the Laravel app.

use Illuminate\Support\Str; // Import Str helper for generating Redis key prefixes.

return [ // Return the configuration array that Laravel reads.

    /* --------------------------------------------------------------------------
     | Default Database Connection Name
     | --------------------------------------------------------------------------
     | Tells Laravel which connection below to use unless specified otherwise.
     */

    'default' => env('DB_CONNECTION', 'sqlite'), // Read DB_CONNECTION from .env; fallback to sqlite.

    /* --------------------------------------------------------------------------
     | Database Connections
     | --------------------------------------------------------------------------
     | Connection settings for sqlite, mysql, mariadb, pgsql, and sqlsrv.
     */

    'connections' => [ // Start of connections array.

        'sqlite' => [ // SQLite connection settings (default for quick local setup).
            'driver' => 'sqlite', // Use the sqlite database driver.
            'url' => env('DB_URL'), // Optional full database URL override.
            'database' => env('DB_DATABASE', database_path('database.sqlite')), // Path to the sqlite file.
            'prefix' => '', // No table prefix for sqlite tables.
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true), // Enforce foreign keys if supported.
            'busy_timeout' => null, // How long to wait if database is locked (null = default).
            'journal_mode' => null, // SQLite journal mode (null = default).
            'synchronous' => null, // SQLite synchronous setting (null = default).
        ], // End sqlite connection.

        'mysql' => [ // MySQL connection settings (used for this project).
            'driver' => 'mysql', // Use the mysql database driver.
            'url' => env('DB_URL'), // Optional full database URL override.
            'host' => env('DB_HOST', '127.0.0.1'), // Database server address from .env.
            'port' => env('DB_PORT', '3306'), // Database server port from .env.
            'database' => env('DB_DATABASE', 'laravel'), // Database name from .env.
            'username' => env('DB_USERNAME', 'root'), // Database username from .env.
            'password' => env('DB_PASSWORD', ''), // Database password from .env.
            'unix_socket' => env('DB_SOCKET', ''), // Optional socket path instead of host/port.
            'charset' => env('DB_CHARSET', 'utf8mb4'), // Character set for storing text/emoji.
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'), // Sorting rules for text.
            'prefix' => '', // No table name prefix.
            'prefix_indexes' => true, // Add prefix to index names when needed.
            'strict' => true, // Enable strict SQL mode to catch bad queries early.
            'engine' => null, // Table engine (null = use MySQL default, usually InnoDB).
            'options' => extension_loaded('pdo_mysql') ? array_filter([ // Only add options if pdo_mysql exists.
                // Use the new PHP 8.5 constant if available, else fall back to the old constant.
                (defined('Pdo\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [], // End options array.
        ], // End mysql connection.

        'mariadb' => [ // MariaDB connection settings (similar to MySQL).
            'driver' => 'mariadb', // Use the mariadb database driver.
            'url' => env('DB_URL'), // Optional full database URL override.
            'host' => env('DB_HOST', '127.0.0.1'), // Database server address from .env.
            'port' => env('DB_PORT', '3306'), // Database server port from .env.
            'database' => env('DB_DATABASE', 'laravel'), // Database name from .env.
            'username' => env('DB_USERNAME', 'root'), // Database username from .env.
            'password' => env('DB_PASSWORD', ''), // Database password from .env.
            'unix_socket' => env('DB_SOCKET', ''), // Optional socket path instead of host/port.
            'charset' => env('DB_CHARSET', 'utf8mb4'), // Character set for storing text/emoji.
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'), // Sorting rules for text.
            'prefix' => '', // No table name prefix.
            'prefix_indexes' => true, // Add prefix to index names when needed.
            'strict' => true, // Enable strict SQL mode.
            'engine' => null, // Table engine (null = MariaDB default).
            'options' => extension_loaded('pdo_mysql') ? array_filter([ // Only add options if pdo_mysql exists.
                // Use the new PHP 8.5 constant if available, else fall back to the old constant.
                (defined('Pdo\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [], // End options array.
        ], // End mariadb connection.

        'pgsql' => [ // PostgreSQL connection settings.
            'driver' => 'pgsql', // Use the pgsql database driver.
            'url' => env('DB_URL'), // Optional full database URL override.
            'host' => env('DB_HOST', '127.0.0.1'), // Database server address.
            'port' => env('DB_PORT', '5432'), // PostgreSQL default port.
            'database' => env('DB_DATABASE', 'laravel'), // Database name.
            'username' => env('DB_USERNAME', 'root'), // Database username.
            'password' => env('DB_PASSWORD', ''), // Database password.
            'charset' => env('DB_CHARSET', 'utf8'), // Character set for PostgreSQL.
            'prefix' => '', // No table name prefix.
            'prefix_indexes' => true, // Add prefix to index names.
            'search_path' => 'public', // Default schema to search.
            'sslmode' => 'prefer', // Prefer SSL connections if available.
        ], // End pgsql connection.

        'sqlsrv' => [ // Microsoft SQL Server connection settings.
            'driver' => 'sqlsrv', // Use the sqlsrv database driver.
            'url' => env('DB_URL'), // Optional full database URL override.
            'host' => env('DB_HOST', 'localhost'), // Database server address.
            'port' => env('DB_PORT', '1433'), // SQL Server default port.
            'database' => env('DB_DATABASE', 'laravel'), // Database name.
            'username' => env('DB_USERNAME', 'root'), // Database username.
            'password' => env('DB_PASSWORD', ''), // Database password.
            'charset' => env('DB_CHARSET', 'utf8'), // Character set.
            'prefix' => '', // No table name prefix.
            'prefix_indexes' => true, // Add prefix to index names.
            // 'encrypt' => env('DB_ENCRYPT', 'yes'), // Optional: force encryption.
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'), // Optional: trust self-signed certs.
        ], // End sqlsrv connection.

    ], // End connections array.

    /* --------------------------------------------------------------------------
     | Migration Repository Table
     | --------------------------------------------------------------------------
     | Stores which migrations have already run so Laravel doesn't repeat them.
     */

    'migrations' => [ // Start migrations settings.
        'table' => 'migrations', // Name of the table that tracks migrations.
        'update_date_on_publish' => true, // Update timestamp when publishing migration files.
    ], // End migrations settings.

    /* --------------------------------------------------------------------------
     | Redis Databases
     | --------------------------------------------------------------------------
     | Configuration for Redis caching/queues (not required for basic setup).
     */

    'redis' => [ // Start redis settings.

        'client' => env('REDIS_CLIENT', 'phpredis'), // Redis client library to use.

        'options' => [ // Global Redis options.
            'cluster' => env('REDIS_CLUSTER', 'redis'), // Cluster mode setting.
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'), // Key prefix to avoid collisions.
            'persistent' => env('REDIS_PERSISTENT', false), // Keep connections open between requests.
        ], // End global options.

        'default' => [ // Default Redis connection.
            'url' => env('REDIS_URL'), // Optional full Redis URL override.
            'host' => env('REDIS_HOST', '127.0.0.1'), // Redis server address.
            'username' => env('REDIS_USERNAME'), // Redis username (optional).
            'password' => env('REDIS_PASSWORD'), // Redis password (optional).
            'port' => env('REDIS_PORT', '6379'), // Redis port.
            'database' => env('REDIS_DB', '0'), // Redis database number.
        ], // End default redis connection.

        'cache' => [ // Redis connection dedicated to cache.
            'url' => env('REDIS_URL'), // Optional full Redis URL override.
            'host' => env('REDIS_HOST', '127.0.0.1'), // Redis server address.
            'username' => env('REDIS_USERNAME'), // Redis username (optional).
            'password' => env('REDIS_PASSWORD'), // Redis password (optional).
            'port' => env('REDIS_PORT', '6379'), // Redis port.
            'database' => env('REDIS_CACHE_DB', '1'), // Separate Redis database for cache.
        ], // End cache redis connection.

    ], // End redis settings.

]; // End main config array.