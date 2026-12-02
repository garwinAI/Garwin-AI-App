<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    foreach (['developer_user_id' => 'INTEGER'] as $column => $type) {
        if ($driver === 'sqlite') {
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN ' . $column . ' INTEGER');
        } elseif ($driver === 'mysql') {
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN ' . $column . ' BIGINT UNSIGNED NULL');
        } elseif ($driver === 'pgsql') {
            $pdo->exec('ALTER TABLE appzone_items ADD COLUMN ' . $column . ' BIGINT');
        }
    }

    if ($driver === 'sqlite') {
        $pdo->exec(
            'CREATE TABLE developer_profiles (
                user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
                payee_name TEXT NOT NULL,
                bank_name TEXT NOT NULL,
                routing_last4 TEXT NOT NULL,
                account_last4 TEXT NOT NULL,
                bank_credentials_encrypted TEXT NOT NULL,
                w9_tax_name TEXT NOT NULL,
                w9_tax_classification TEXT NOT NULL,
                w9_tax_id_encrypted TEXT NOT NULL,
                w9_address TEXT NOT NULL,
                w9_signed_name TEXT NOT NULL,
                w9_signed_at TEXT NOT NULL,
                w9_status TEXT NOT NULL DEFAULT \'submitted\',
                agreement_version TEXT NOT NULL,
                agreement_signed_name TEXT NOT NULL,
                agreement_signed_at TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                app_id INTEGER NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                buyer_user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                developer_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
                gross_cents INTEGER NOT NULL,
                fee_cents INTEGER NOT NULL,
                net_cents INTEGER NOT NULL,
                sale_at TEXT NOT NULL,
                eligible_at TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT \'held\',
                payout_id INTEGER REFERENCES appzone_payouts(id) ON DELETE SET NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_payouts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                developer_user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                amount_cents INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT \'pending\',
                scheduled_for TEXT NOT NULL,
                paid_at TEXT,
                vendor_reference TEXT,
                created_at TEXT NOT NULL
            )'
        );
    } elseif ($driver === 'mysql') {
        $pdo->exec(
            'CREATE TABLE developer_profiles (
                user_id BIGINT UNSIGNED PRIMARY KEY,
                payee_name VARCHAR(255) NOT NULL,
                bank_name VARCHAR(255) NOT NULL,
                routing_last4 VARCHAR(4) NOT NULL,
                account_last4 VARCHAR(17) NOT NULL,
                bank_credentials_encrypted TEXT NOT NULL,
                w9_tax_name VARCHAR(255) NOT NULL,
                w9_tax_classification VARCHAR(64) NOT NULL,
                w9_tax_id_encrypted TEXT NOT NULL,
                w9_address TEXT NOT NULL,
                w9_signed_name VARCHAR(255) NOT NULL,
                w9_signed_at DATETIME NOT NULL,
                w9_status VARCHAR(16) NOT NULL DEFAULT \'submitted\',
                agreement_version VARCHAR(32) NOT NULL,
                agreement_signed_name VARCHAR(255) NOT NULL,
                agreement_signed_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                CONSTRAINT developer_profile_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE appzone_payouts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                developer_user_id BIGINT UNSIGNED NOT NULL,
                amount_cents BIGINT UNSIGNED NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT \'pending\',
                scheduled_for DATETIME NOT NULL,
                paid_at DATETIME NULL,
                vendor_reference VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                CONSTRAINT appzone_payout_developer_fk FOREIGN KEY (developer_user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE appzone_transactions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                app_id BIGINT UNSIGNED NOT NULL,
                buyer_user_id BIGINT UNSIGNED NOT NULL,
                developer_user_id BIGINT UNSIGNED NULL,
                gross_cents BIGINT UNSIGNED NOT NULL,
                fee_cents BIGINT UNSIGNED NOT NULL,
                net_cents BIGINT UNSIGNED NOT NULL,
                sale_at DATETIME NOT NULL,
                eligible_at DATETIME NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT \'held\',
                payout_id BIGINT UNSIGNED NULL,
                CONSTRAINT appzone_transaction_app_fk FOREIGN KEY (app_id) REFERENCES appzone_items(id) ON DELETE CASCADE,
                CONSTRAINT appzone_transaction_buyer_fk FOREIGN KEY (buyer_user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT appzone_transaction_developer_fk FOREIGN KEY (developer_user_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT appzone_transaction_payout_fk FOREIGN KEY (payout_id) REFERENCES appzone_payouts(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } elseif ($driver === 'pgsql') {
        $pdo->exec(
            'CREATE TABLE developer_profiles (
                user_id BIGINT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
                payee_name VARCHAR(255) NOT NULL,
                bank_name VARCHAR(255) NOT NULL,
                routing_last4 VARCHAR(4) NOT NULL,
                account_last4 VARCHAR(17) NOT NULL,
                bank_credentials_encrypted TEXT NOT NULL,
                w9_tax_name VARCHAR(255) NOT NULL,
                w9_tax_classification VARCHAR(64) NOT NULL,
                w9_tax_id_encrypted TEXT NOT NULL,
                w9_address TEXT NOT NULL,
                w9_signed_name VARCHAR(255) NOT NULL,
                w9_signed_at TIMESTAMP NOT NULL,
                w9_status VARCHAR(16) NOT NULL DEFAULT \'submitted\',
                agreement_version VARCHAR(32) NOT NULL,
                agreement_signed_name VARCHAR(255) NOT NULL,
                agreement_signed_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP NOT NULL,
                updated_at TIMESTAMP NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_payouts (
                id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
                developer_user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                amount_cents BIGINT NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT \'pending\',
                scheduled_for TIMESTAMP NOT NULL,
                paid_at TIMESTAMP,
                vendor_reference VARCHAR(255),
                created_at TIMESTAMP NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE appzone_transactions (
                id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
                app_id BIGINT NOT NULL REFERENCES appzone_items(id) ON DELETE CASCADE,
                buyer_user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                developer_user_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
                gross_cents BIGINT NOT NULL,
                fee_cents BIGINT NOT NULL,
                net_cents BIGINT NOT NULL,
                sale_at TIMESTAMP NOT NULL,
                eligible_at TIMESTAMP NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT \'held\',
                payout_id BIGINT REFERENCES appzone_payouts(id) ON DELETE SET NULL
            )'
        );
    } else {
        throw new RuntimeException('Unsupported migration database driver.');
    }
};
