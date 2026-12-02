<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class AppZonePackageStorage
{
    public const MIN_QUOTA_BYTES = 107374182;
    public const MAX_QUOTA_BYTES = 536870912;

    public function __construct(
        private readonly PDO $pdo,
        private readonly StorageProvisioner $storage
    ) {
    }

    public function install(int $userId, int $appId): string
    {
        $existing = $this->pdo->prepare(
            'SELECT folder_name FROM appzone_user_packages WHERE user_id = :user_id AND app_id = :app_id'
        );
        $existing->execute(['user_id' => $userId, 'app_id' => $appId]);
        $folderName = $existing->fetchColumn();
        if (is_string($folderName)) {
            return $folderName;
        }

        $itemStatement = $this->pdo->prepare(
            'SELECT i.name, i.product_type, i.file_size_bytes, s.storage_key
             FROM appzone_items i
             JOIN storage_accounts s ON s.user_id = :user_id
             WHERE i.id = :app_id AND i.is_published = 1'
        );
        $itemStatement->execute(['user_id' => $userId, 'app_id' => $appId]);
        $item = $itemStatement->fetch(PDO::FETCH_ASSOC);
        if ($item === false) {
            throw new RuntimeException('The AppZone item or user storage is unavailable.');
        }

        $size = max(0, (int) ($item['file_size_bytes'] ?? 0));
        $account = $this->pdo->prepare(
            'SELECT app_code_quota_bytes, app_code_used_bytes
             FROM storage_accounts WHERE user_id = :user_id'
        );
        $account->execute(['user_id' => $userId]);
        $limits = $account->fetch(PDO::FETCH_ASSOC);
        if ($limits === false) {
            throw new RuntimeException('AppZone code storage is not configured.');
        }
        if ($size > self::MAX_QUOTA_BYTES || (int) $limits['app_code_used_bytes'] + $size > self::MAX_QUOTA_BYTES) {
            throw new RuntimeException('AppZone packages may use up to 0.50 GB of storage per user.');
        }

        $folderName = $this->uniqueFolderName($userId, (string) $item['name'], (string) $item['product_type']);
        $this->storage->createFolderForUser((string) $item['storage_key'], $folderName);
        $now = gmdate('Y-m-d H:i:s');

        try {
            $this->pdo->beginTransaction();
            $reserve = $this->pdo->prepare(
                'UPDATE storage_accounts
                 SET app_code_quota_bytes = CASE
                        WHEN app_code_used_bytes + :quota_size > app_code_quota_bytes
                        THEN app_code_used_bytes + :quota_reserve_size
                        ELSE app_code_quota_bytes
                     END,
                     app_code_used_bytes = app_code_used_bytes + :used_size,
                     updated_at = :updated_at
                 WHERE user_id = :user_id AND app_code_used_bytes + :limit_size <= :max_quota'
            );
            $reserve->execute([
                'quota_size' => $size,
                'quota_reserve_size' => $size,
                'used_size' => $size,
                'updated_at' => $now,
                'user_id' => $userId,
                'limit_size' => $size,
                'max_quota' => self::MAX_QUOTA_BYTES,
            ]);
            if ($reserve->rowCount() !== 1) {
                throw new RuntimeException('AppZone package storage is full.');
            }

            $this->pdo->prepare(
                'INSERT INTO storage_folders (user_id, folder_name, created_at)
                 VALUES (:user_id, :folder_name, :created_at)'
            )->execute([
                'user_id' => $userId,
                'folder_name' => $folderName,
                'created_at' => $now,
            ]);
            $this->pdo->prepare(
                'INSERT INTO appzone_user_packages (user_id, app_id, folder_name, package_size_bytes, installed_at)
                 VALUES (:user_id, :app_id, :folder_name, :package_size_bytes, :installed_at)'
            )->execute([
                'user_id' => $userId,
                'app_id' => $appId,
                'folder_name' => $folderName,
                'package_size_bytes' => $size,
                'installed_at' => $now,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            try {
                $this->storage->removeEmptyFolderForUser((string) $item['storage_key'], $folderName);
            } catch (\Throwable $cleanupException) {
                throw new RuntimeException('AppZone package provisioning failed and storage cleanup also failed.', 0, $cleanupException);
            }
            throw $exception;
        }

        return $folderName;
    }

    public function uninstall(int $userId, int $appId): void
    {
        $statement = $this->pdo->prepare(
            'SELECT p.folder_name, p.package_size_bytes, s.storage_key
             FROM appzone_user_packages p
             JOIN storage_accounts s ON s.user_id = p.user_id
             WHERE p.user_id = :user_id AND p.app_id = :app_id'
        );
        $statement->execute(['user_id' => $userId, 'app_id' => $appId]);
        $package = $statement->fetch(PDO::FETCH_ASSOC);
        if ($package === false) {
            return;
        }

        $this->storage->removeManagedFolderForUser((string) $package['storage_key'], (string) $package['folder_name']);
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'DELETE FROM appzone_user_packages WHERE user_id = :user_id AND app_id = :app_id'
            )->execute(['user_id' => $userId, 'app_id' => $appId]);
            $this->pdo->prepare(
                'DELETE FROM storage_folders WHERE user_id = :user_id AND folder_name = :folder_name'
            )->execute(['user_id' => $userId, 'folder_name' => $package['folder_name']]);
            $size = (int) $package['package_size_bytes'];
            $this->pdo->prepare(
                'UPDATE storage_accounts
                 SET app_code_quota_bytes = CASE
                        WHEN app_code_used_bytes - :quota_subtract < :min_quota THEN :min_quota
                        ELSE app_code_used_bytes - :quota_subtract
                     END,
                     app_code_used_bytes = CASE WHEN app_code_used_bytes >= :check_size THEN app_code_used_bytes - :subtract_size ELSE 0 END,
                     updated_at = :updated_at
                 WHERE user_id = :user_id'
            )->execute([
                'check_size' => $size,
                'subtract_size' => $size,
                'quota_subtract' => $size,
                'min_quota' => self::MIN_QUOTA_BYTES,
                'updated_at' => gmdate('Y-m-d H:i:s'),
                'user_id' => $userId,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function uniqueFolderName(int $userId, string $name, string $type): string
    {
        $extensions = [
            'app' => 'app',
            'widget' => 'wgt',
            'theme' => 'thm',
            'plugin' => 'plg',
            'tool' => 'tool',
        ];
        $extension = $extensions[strtolower($type)] ?? 'app';
        $stem = preg_replace('/[^A-Za-z0-9 _-]/', '', trim($name)) ?? '';
        $stem = trim($stem, ' _-');
        if ($stem === '') {
            $stem = 'AppZone Item';
        }
        $stem = mb_substr($stem, 0, 64 - strlen($extension) - 1);
        $base = $stem . '.' . $extension;
        $candidate = $base;
        $suffix = 2;
        $exists = $this->pdo->prepare(
            'SELECT 1 FROM storage_folders WHERE user_id = :user_id AND folder_name = :folder_name'
        );
        do {
            $exists->execute(['user_id' => $userId, 'folder_name' => $candidate]);
            if ($exists->fetchColumn() === false) {
                return $candidate;
            }
            $tail = '-' . $suffix++ . '.' . $extension;
            $candidate = mb_substr($stem, 0, 64 - strlen($tail)) . $tail;
        } while (true);
    }
}
