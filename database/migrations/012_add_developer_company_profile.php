<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $statement = match ($driver) {
        'sqlite' => 'CREATE TABLE developer_company_profiles (
            user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
            company_name TEXT NOT NULL,
            business_address TEXT NOT NULL,
            support_email TEXT,
            support_phone TEXT,
            website_url TEXT,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            CHECK (support_email IS NOT NULL OR support_phone IS NOT NULL)
        )',
        'mysql' => 'CREATE TABLE developer_company_profiles (
            user_id BIGINT UNSIGNED PRIMARY KEY,
            company_name VARCHAR(255) NOT NULL,
            business_address TEXT NOT NULL,
            support_email VARCHAR(255) NULL,
            support_phone VARCHAR(40) NULL,
            website_url VARCHAR(2048) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            CONSTRAINT developer_company_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'pgsql' => 'CREATE TABLE developer_company_profiles (
            user_id BIGINT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
            company_name VARCHAR(255) NOT NULL,
            business_address TEXT NOT NULL,
            support_email VARCHAR(255),
            support_phone VARCHAR(40),
            website_url VARCHAR(2048),
            created_at TIMESTAMP NOT NULL,
            updated_at TIMESTAMP NOT NULL,
            CHECK (support_email IS NOT NULL OR support_phone IS NOT NULL)
        )',
        default => throw new RuntimeException('Unsupported migration database driver.'),
    };
    $pdo->exec($statement);
};
