<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;

final class SearchController
{
    public function index(): void
    {
        $user = current_user();
        if ($user === null) {
            redirect('/login');
        }
        if ($user['is_admin']) {
            redirect('/admin');
        }

        $queryInput = $_GET['q'] ?? '';
        $query = is_string($queryInput) ? trim($queryInput) : '';
        $results = (new GlobalSearchService(app_db()))->search((int) $user['id'], $query);

        render('search/index', [
            'title' => $query === '' ? 'Search' : 'Search: ' . mb_substr($query, 0, 100),
            'user' => $user,
            'query' => mb_substr($query, 0, 100),
            'results' => $results,
        ]);
    }
}
