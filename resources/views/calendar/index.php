<section class="page-heading">
    <div>
        <p class="eyebrow">YOUR WORKSPACE</p>
        <h1>Calendar</h1>
        <p class="page-subtitle">Plan and manage your events. All times are shown in UTC.</p>
    </div>
    <a class="button button-small" href="#event-form">New event</a>
</section>

<?php if ($flashMessage !== null): ?>
    <div class="admin-alert <?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>

<section class="calendar-panel" aria-label="<?= e($monthLabel) ?> calendar">
    <div class="calendar-toolbar">
        <a class="button button-small button-secondary" href="/calendar?month=<?= e($previousMonth) ?>" aria-label="Previous month">‹</a>
        <h2><?= e($monthLabel) ?></h2>
        <a class="button button-small button-secondary" href="/calendar?month=<?= e($nextMonth) ?>" aria-label="Next month">›</a>
    </div>
    <div class="calendar-grid" role="grid" aria-label="<?= e($monthLabel) ?>">
        <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $weekday): ?>
            <div class="calendar-weekday" role="columnheader"><?= e($weekday) ?></div>
        <?php endforeach; ?>
        <?php foreach ($calendarDays as $day): ?>
            <div class="calendar-day <?= $day['in_month'] ? '' : 'outside-month' ?>" role="gridcell" aria-label="<?= e($day['date']) ?>">
                <time class="calendar-day-number" datetime="<?= e($day['date']) ?>"><?= e($day['day']) ?></time>
                <?php foreach ($day['events'] as $event): ?>
                    <a class="calendar-event" href="/calendar?month=<?= e($month) ?>&amp;edit=<?= e((string) $event['id']) ?>#event-form">
                        <time datetime="<?= e(str_replace(' ', 'T', $event['starts_at'])) ?>Z"><?= e(substr($event['starts_at'], 11, 5)) ?></time>
                        <span><?= e($event['title']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
