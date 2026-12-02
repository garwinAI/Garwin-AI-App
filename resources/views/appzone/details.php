<section class="appzone-details-heading">
    <a class="text-link" href="/appzone">← Back to AppZone</a>
</section>

<?php if ($flashMessage !== null): ?>
    <div class="admin-alert <?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>

<?php
$monthly = (int) ($item['monthly_price_cents'] ?? 0) ?: (int) $item['price_cents'];
$yearly = (int) ($item['yearly_price_cents'] ?? 0);
$subscribed = (int) $item['subscribed'] > 0;
$active = (int) $item['is_active'] > 0;
$developer = trim((string) ($item['publisher_name'] ?? $item['developer_name'] ?? '')) ?: 'GarwinAI';
$version = trim((string) ($item['current_version'] ?? '')) ?: '1.0.0';
$fileSize = (int) ($item['file_size_bytes'] ?? 0);
$mainImage = trim((string) ($item['main_image_url'] ?? ''));
$productType = trim((string) ($item['product_type'] ?? 'app'));
$supportsUrl = trim((string) ($item['supports_launch_url'] ?? ''));
$created = substr((string) $item['created_at'], 0, 10);
$updated = substr((string) $item['updated_at'], 0, 10);
?>

<section class="appzone-details-shell">
    <div class="appzone-details-media">
        <?php if ($mainImage !== ''): ?>
            <img src="<?= e($mainImage) ?>" alt="<?= e($item['name']) ?> preview">
        <?php else: ?>
            <div class="appzone-details-placeholder" aria-label="<?= e($item['name']) ?> preview">▦</div>
        <?php endif; ?>
    </div>

    <aside class="appzone-details-purchase">
        <p class="eyebrow"><?= e(strtoupper($productType)) ?></p>
        <h1><?= e($item['name']) ?></h1>
        <p class="appzone-details-by">by <?= e($developer) ?></p>

        <div class="appzone-billing-toggle" role="group" aria-label="Billing cycle">
            <button type="button" class="is-selected" data-billing="monthly">Monthly</button>
            <button type="button" data-billing="yearly">Yearly</button>
        </div>
        <div class="appzone-price-display">
            <strong data-monthly-price><?= $monthly === 0 ? 'Free' : '$' . number_format($monthly / 100, 2) ?></strong>
            <?php if ($monthly !== 0): ?><span>/ month</span><?php endif; ?>
            <strong data-yearly-price hidden><?= $yearly === 0 ? 'Free' : '$' . number_format($yearly / 100, 2) ?></strong>
            <?php if ($yearly !== 0): ?><span data-yearly-label hidden>/ year</span><?php endif; ?>
        </div>

        <?php if (!$subscribed): ?>
            <form method="post" action="<?= $monthly === 0 ? '/appzone/subscribe' : '/appzone/purchase' ?>">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="app_id" value="<?= (int) $item['id'] ?>">
                <input type="hidden" name="billing_cycle" value="<?= $item['billing_cycle'] ?? 'monthly' ?>">
                <button class="button appzone-details-primary" type="submit">Subscribe</button>
            </form>
        <?php else: ?>
            <div class="appzone-subscription-state">Subscribed</div>
            <form method="post" action="/appzone/unsubscribe" onsubmit="return confirm('Unsubscribe from <?= e($item['name']) ?>? The item must be deactivated first.');">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="app_id" value="<?= (int) $item['id'] ?>">
                <button class="button button-secondary appzone-details-primary" type="submit">Unsubscribe</button>
            </form>
        <?php endif; ?>

        <?php if ($subscribed): ?>
            <form method="post" action="/appzone/activation">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="app_id" value="<?= (int) $item['id'] ?>">
                <input type="hidden" name="action" value="<?= $active ? 'deactivate' : 'activate' ?>">
                <button class="button button-secondary appzone-details-primary" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($active): ?>
            <?php
            $goUrl = $supportsUrl !== '' ? $supportsUrl : '/appzone/open?id=' . (int) $item['id'];
            ?>
            <a class="button appzone-go-button" href="<?= e($goUrl) ?>">GO</a>
        <?php endif; ?>

        <dl class="appzone-details-meta">
            <div><dt>Current version</dt><dd><?= e($version) ?></dd></div>
            <div><dt>File size</dt><dd><?= $fileSize > 0 ? number_format($fileSize / 1048576, 2) . ' MB' : 'Not listed' ?></dd></div>
            <div><dt>Created</dt><dd><?= e($created) ?></dd></div>
            <div><dt>Last updated</dt><dd><?= e($updated) ?></dd></div>
        </dl>
    </aside>

    <div class="appzone-details-content">
        <h2>Description</h2>
        <p><?= nl2br(e($item['description'])) ?></p>

        <h2>Other releases</h2>
        <?php if ($releases === []): ?>
            <p class="appzone-empty-note">No release history has been published for this item.</p>
        <?php else: ?>
            <div class="appzone-release-list">
                <?php foreach ($releases as $release): ?>
                    <article>
                        <strong><?= e($release['version']) ?></strong>
                        <time datetime="<?= e(substr((string) $release['released_at'], 0, 10)) ?>"><?= e(substr((string) $release['released_at'], 0, 10)) ?></time>
                        <?php if (trim((string) $release['release_notes']) !== ''): ?>
                            <p><?= nl2br(e($release['release_notes'])) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
(() => {
    const buttons = document.querySelectorAll('.appzone-billing-toggle button');
    const monthly = document.querySelector('[data-monthly-price]');
    const yearly = document.querySelector('[data-yearly-price]');
    const monthlySuffix = monthly?.nextElementSibling;
    const yearlySuffix = document.querySelector('[data-yearly-label]');
    const cycleInput = document.querySelector('input[name="billing_cycle"]');
    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            buttons.forEach((item) => item.classList.remove('is-selected'));
            button.classList.add('is-selected');
            const yearlySelected = button.dataset.billing === 'yearly';
            monthly.hidden = yearlySelected;
            if (monthlySuffix) monthlySuffix.hidden = yearlySelected;
            yearly.hidden = !yearlySelected;
            if (yearlySuffix) yearlySuffix.hidden = !yearlySelected;
            if (cycleInput) cycleInput.value = yearlySelected ? 'yearly' : 'monthly';
        });
    });
})();
</script>
