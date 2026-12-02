<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    foreach ([
        'main_image_url' => 'TEXT',
        'developer_name' => 'TEXT',
        'current_version' => 'TEXT',
        'file_size_bytes' => 'INTEGER',
        'product_type' => 'TEXT',
        'supports_launch_url' => 'TEXT',
        'monthly_price_cents' => 'INTEGER',
        'yearly_price_cents' => 'INTEGER',
    ] as $column => $type) {
        if ($driver === 'sqlite') {
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN ' . $column . ' ' . $type);
        } elseif ($driver === 'mysql') {
            $sqlType = str_starts_with($type, 'INTEGER') ? 'BIGINT UNSIGNED NOT NULL DEFAULT 0' : 'TEXT NULL';
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN `' . $column . '` ' . $sqlType);
        } elseif ($driver === 'pgsql') {
            $sqlType = $type === 'INTEGER' ? 'BIGINT NOT NULL DEFAULT 0' : 'TEXT';
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN ' . $column . ' ' . $sqlType);
        }
    }

    if ($driver === 'sqlite') {
        $pdo->exec(
            'CREATE TABLE appzone_subscriptions (
                app_id INTEGER NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                billing_cycle TEXT NOT NULL CHECK (billing_cycle IN (\'monthly\', \'yearly\')),
                subscribed_at TEXT NOT NULL,
                UNIQUE (app_id, user_id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_activations (
                app_id INTEGER NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                is_active INTEGER NOT NULL DEFAULT 0,
                activated_at TEXT,
                UNIQUE (app_id, user_id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_releases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                app_id INTEGER NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                version TEXT NOT NULL,
                release_notes TEXT NOT NULL DEFAULT \'\',
                released_at TEXT NOT NULL
            )'
        );
    } elseif ($driver === 'mysql') {
        $pdo->exec(
            'CREATE TABLE appzone_subscriptions (
                app_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                billing_cycle VARCHAR(8) NOT NULL,
                subscribed_at DATETIME NOT NULL,
                UNIQUE KEY appzone_subscription_user (app_id, user_id),
                CONSTRAINT appzone_subscription_app_fk FOREIGN KEY (app_id) REFERENCES appzone_items(id) ON DELETE CASCADE,
                CONSTRAINT appzone_subscription_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE appzone_activations (
                app_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 0,
                activated_at DATETIME NULL,
                UNIQUE KEY appzone_activation_user (app_id, user_id),
                CONSTRAINT appzone_activation_app_fk FOREIGN KEY (app_id) REFERENCES appzone_items(id) ON DELETE CASCADE,
                CONSTRAINT appzone_activation_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE appzone_releases (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                app_id BIGINT UNSIGNED NOT NULL,
                version VARCHAR(64) NOT NULL,
                release_notes TEXT NOT NULL,
                released_at DATETIME NOT NULL,
                CONSTRAINT appzone_release_app_fk FOREIGN KEY (app_id) REFERENCES appzone_items(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } elseif ($driver === 'pgsql') {
        $pdo->exec(
            'CREATE TABLE appzone_subscriptions (
                app_id BIGINT NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                billing_cycle VARCHAR(8) NOT NULL CHECK (billing_cycle IN (\'monthly\', \'yearly\')),
                subscribed_at TIMESTAMP NOT NULL,
                UNIQUE (app_id, user_id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_activations (
                app_id BIGINT NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                is_active SMALLINT NOT NULL DEFAULT 0,
                activated_at TIMESTAMP,
                UNIQUE (app_id, user_id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_releases (
                id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
                app_id BIGINT NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                version VARCHAR(64) NOT NULL,
                release_notes TEXT NOT NULL DEFAULT \'\',
                released_at TIMESTAMP NOT NULL
            )'
        );
    } else {
        throw new RuntimeException('Unsupported migration database driver.');
    }
};
