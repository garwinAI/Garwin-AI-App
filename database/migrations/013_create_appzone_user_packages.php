<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $pdo->exec(
            'ALTER TABLE storage_accounts ADD COLUMN app_code_quota_bytes INTEGER NOT NULL DEFAULT 107374182'
        );
        $pdo->exec(
            'ALTER TABLE storage_accounts ADD COLUMN app_code_used_bytes INTEGER NOT NULL DEFAULT 0'
        );
        $pdo->exec(
            'CREATE TABLE appzone_user_packages (
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                app_id INTEGER NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                folder_name TEXT NOT NULL,
                package_size_bytes INTEGER NOT NULL DEFAULT 0,
                installed_at TEXT NOT NULL,
                PRIMARY KEY (user_id, app_id),
                UNIQUE (user_id, folder_name)
            )'
        );
    } elseif ($driver === 'mysql') {
        $pdo->exec(
            'ALTER TABLE storage_accounts
             ADD COLUMN app_code_quota_bytes BIGINT UNSIGNED NOT NULL DEFAULT 107374182,
             ADD COLUMN app_code_used_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0'
        );
        $pdo->exec(
            'CREATE TABLE appzone_user_packages (
                user_id BIGINT UNSIGNED NOT NULL,
                app_id BIGINT UNSIGNED NOT NULL,
                folder_name VARCHAR(80) NOT NULL,
                package_size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
                installed_at DATETIME NOT NULL,
                PRIMARY KEY (user_id, app_id),
                UNIQUE KEY appzone_user_package_folder (user_id, folder_name),
                CONSTRAINT appzone_user_package_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT appzone_user_package_app_fk FOREIGN KEY (app_id) REFERENCES appzone_items(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } elseif ($driver === 'pgsql') {
        $pdo->exec(
            'ALTER TABLE storage_accounts
             ADD COLUMN app_code_quota_bytes BIGINT NOT NULL DEFAULT 107374182,
             ADD COLUMN app_code_used_bytes BIGINT NOT NULL DEFAULT 0'
        );
        $pdo->exec(
            'CREATE TABLE appzone_user_packages (
                user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                app_id BIGINT NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                folder_name VARCHAR(80) NOT NULL,
                package_size_bytes BIGINT NOT NULL DEFAULT 0,
                installed_at TIMESTAMP NOT NULL,
                PRIMARY KEY (user_id, app_id),
                UNIQUE (user_id, folder_name)
            )'
        );
    } else {
        throw new RuntimeException('Unsupported migration database driver.');
    }
};
