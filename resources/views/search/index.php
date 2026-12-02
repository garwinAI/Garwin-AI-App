<?php
$query = (string) ($query ?? '');
$results = is_array($results ?? null) ? $results : [];
$total = count($results['documents']) + count($results['calendar']) + count($results['conversations']) + count($results['apps']) + count($results['folders']);
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Workspace</p>
        <h1>Search</h1>
    </div>
</section>

<section class="surface-card" style="margin-bottom:16px;">
    <form method="get" action="/search" class="storage-toolbar" style="grid-template-columns:minmax(0,1fr) auto;">
        <input type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Search documents, events, conversations, apps, and folders" aria-label="Search workspace" autofocus>
        <button class="button button-primary" type="submit">Search</button>
    </form>
</section>

<?php if ($query === ''): ?>
    <section class="surface-card">
        <div class="empty-state">
            <strong>Search your workspace</strong>
            <span>Enter a name or phrase to find content across Garwin AI.</span>
        </div>
    </section>
<?php elseif ($total === 0): ?>
    <section class="surface-card">
        <div class="empty-state">
            <strong>No results for “<?= e($query) ?>”</strong>
            <span>Try a shorter or different search phrase.</span>
        </div>
    </section>
<?php else: ?>
    <div class="search-results-grid">
        <?php if ($results['documents'] !== []): ?>
            <section class="surface-card">
                <h2>Wordbase</h2>
                <?php foreach ($results['documents'] as $document): ?>
                    <a class="list-row" href="/wordbase?id=<?= (int) $document['id'] ?>">
                        <strong><?= e($document['title']) ?></strong>
                        <span><?= e(mb_substr(trim((string) $document['content']), 0, 140)) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($results['calendar'] !== []): ?>
            <section class="surface-card">
                <h2>Calendar</h2>
                <?php foreach ($results['calendar'] as $event): ?>
                    <a class="list-row" href="/calendar?date=<?= e(substr((string) $event['starts_at'], 0, 10)) ?>">
                        <strong><?= e($event['title']) ?></strong>
                        <span><?= e($event['starts_at']) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($results['conversations'] !== []): ?>
            <section class="surface-card">
                <h2>AI Assistant</h2>
                <?php foreach ($results['conversations'] as $conversation): ?>
                    <a class="list-row" href="/assistant?conversation=<?= (int) $conversation['id'] ?>">
                        <strong><?= e($conversation['title']) ?></strong>
                        <span><?= e($conversation['updated_at']) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($results['apps'] !== []): ?>
            <section class="surface-card">
                <h2>AppZone</h2>
                <?php foreach ($results['apps'] as $app): ?>
                    <a class="list-row" href="/appzone/open?id=<?= (int) $app['id'] ?>">
                        <strong><?= e($app['name']) ?></strong>
                        <span><?= e(mb_substr((string) $app['description'], 0, 140)) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($results['folders'] !== []): ?>
            <section class="surface-card">
                <h2>Storage folders</h2>
                <?php foreach ($results['folders'] as $folder): ?>
                    <a class="list-row" href="/storage?folder=<?= e(rawurlencode((string) $folder['folder_name'])) ?>">
                        <strong><?= e($folder['folder_name']) ?></strong>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>
