<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class GlobalSearchService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{
     *   documents: list<array<string, mixed>>,
     *   calendar: list<array<string, mixed>>,
     *   conversations: list<array<string, mixed>>,
     *   apps: list<array<string, mixed>>,
     *   folders: list<array<string, mixed>>
     * }
     */
    public function search(int $userId, string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [
                'documents' => [],
                'calendar' => [],
                'conversations' => [],
                'apps' => [],
                'folders' => [],
            ];
        }

        $query = mb_substr($query, 0, 100);
        $pattern = '%' . $query . '%';

        $documents = $this->pdo->prepare(
            'SELECT id, title, content, updated_at
             FROM wordbase_documents
             WHERE user_id = :user_id
               AND (title LIKE :pattern OR content LIKE :pattern)
             ORDER BY updated_at DESC LIMIT 20'
        );
        $documents->execute(['user_id' => $userId, 'pattern' => $pattern]);

        $calendar = $this->pdo->prepare(
            'SELECT id, title, description, starts_at, ends_at
             FROM calendar_events
             WHERE user_id = :user_id
               AND (title LIKE :pattern OR description LIKE :pattern)
             ORDER BY starts_at DESC LIMIT 20'
        );
        $calendar->execute(['user_id' => $userId, 'pattern' => $pattern]);

        $conversations = $this->pdo->prepare(
            'SELECT c.id, c.title, c.updated_at
             FROM ai_conversations c
             LEFT JOIN ai_messages m ON m.conversation_id = c.id
             WHERE c.user_id = :user_id
               AND (c.title LIKE :pattern OR m.content LIKE :pattern)
             GROUP BY c.id, c.title, c.updated_at
             ORDER BY c.updated_at DESC LIMIT 20'
        );
        $conversations->execute(['user_id' => $userId, 'pattern' => $pattern]);

        $apps = $this->pdo->prepare(
            'SELECT id, name, description, launch_url
             FROM appzone_items
             WHERE is_published = 1
               AND (name LIKE :pattern OR description LIKE :pattern)
             ORDER BY name ASC LIMIT 20'
        );
        $apps->execute(['pattern' => $pattern]);

        $folders = $this->pdo->prepare(
            'SELECT id, folder_name
             FROM storage_folders
             WHERE user_id = :user_id
               AND folder_name LIKE :pattern
             ORDER BY folder_name ASC LIMIT 20'
        );
        $folders->execute(['user_id' => $userId, 'pattern' => $pattern]);

        return [
            'documents' => $documents->fetchAll(PDO::FETCH_ASSOC),
            'calendar' => $calendar->fetchAll(PDO::FETCH_ASSOC),
            'conversations' => $conversations->fetchAll(PDO::FETCH_ASSOC),
            'apps' => $apps->fetchAll(PDO::FETCH_ASSOC),
            'folders' => $folders->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
}
