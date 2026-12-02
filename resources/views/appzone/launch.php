<section class="appzone-launch-heading">
    <div>
        <a class="text-link" href="/appzone">← AppZone</a>
        <h1><?= e($app['name']) ?></h1>
    </div>
    <a class="button button-secondary button-small" href="<?= e($launchUrl) ?>" target="_blank" rel="noopener noreferrer">Open separately ↗</a>
</section>

<section class="appzone-launch-shell" aria-label="<?= e($app['name']) ?> workspace">
    <div class="appzone-frame-panel">
        <iframe
            id="appzone-app-frame"
            title="<?= e($app['name']) ?>"
            src="<?= e($launchUrl) ?>"
            sandbox="allow-scripts allow-same-origin allow-forms allow-popups"
            referrerpolicy="no-referrer"
        ></iframe>
    </div>

    <aside class="appzone-assistant-panel" aria-label="Assistant bridge">
        <div>
            <p class="eyebrow">GARWIN ASSISTANT</p>
            <h2>App assistant</h2>
        </div>
        <p class="appzone-assistant-note">
            Context is shared only after you send a message. Apps must use the Garwin message bridge.
        </p>
        <label class="checkbox-label">
            <input id="appzone-share-context" type="checkbox">
            Share app context
        </label>
        <div id="appzone-context-preview" class="appzone-context-preview" hidden></div>
        <form id="appzone-assistant-form" class="appzone-assistant-form" method="post" action="/assistant/send">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="conversation_id" value="<?= $conversation !== null ? (int) $conversation['id'] : '' ?>">
            <input type="hidden" name="app_id" value="<?= (int) $app['id'] ?>">
            <input type="hidden" id="appzone-app-context" name="app_context" value="">
            <input type="hidden" name="return_to_app_id" value="<?= (int) $app['id'] ?>">
            <label class="sr-only" for="appzone-assistant-message">Ask the assistant</label>
            <textarea id="appzone-assistant-message" name="message" rows="4" maxlength="4000" placeholder="Ask about this app…" required></textarea>
            <button class="button button-small" type="submit">Send to assistant</button>
        </form>
    </aside>
</section>

<script>
(() => {
    const frame = document.getElementById('appzone-app-frame');
    const shareContext = document.getElementById('appzone-share-context');
    const contextInput = document.getElementById('appzone-app-context');
    const contextPreview = document.getElementById('appzone-context-preview');
    const allowedOrigin = new URL(frame.src, window.location.origin).origin;
    let appContext = null;

    window.addEventListener('message', (event) => {
        if (event.source !== frame.contentWindow || event.origin !== allowedOrigin) return;
        if (!event.data || event.data.type !== 'garwin.app.context') return;
        if (typeof event.data.payload !== 'object' || event.data.payload === null) return;

        appContext = event.data.payload;
        if (shareContext.checked) {
            contextInput.value = JSON.stringify(appContext).slice(0, 12000);
            contextPreview.textContent = 'App context: ' + JSON.stringify(appContext).slice(0, 500);
            contextPreview.hidden = false;
        }
    });

    shareContext.addEventListener('change', () => {
        if (shareContext.checked && appContext !== null) {
            contextInput.value = JSON.stringify(appContext).slice(0, 12000);
            contextPreview.textContent = 'App context: ' + JSON.stringify(appContext).slice(0, 500);
            contextPreview.hidden = false;
        } else {
            contextInput.value = '';
            contextPreview.hidden = true;
        }
    });

    <?php if ($conversation !== null && $conversation['reply'] !== ''): ?>
    frame.addEventListener('load', () => {
        frame.contentWindow.postMessage({
            type: 'garwin.assistant.reply',
            payload: <?= json_encode(['text' => mb_substr($conversation['reply'], 0, 4000)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        }, allowedOrigin);
    }, { once: true });
    <?php endif; ?>
})();
</script>
