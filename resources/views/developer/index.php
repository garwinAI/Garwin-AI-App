<section class="page-heading">
    <div>
        <p class="eyebrow">DEVELOPER PROGRAM</p>
        <h1>Developer App</h1>
        <p class="page-subtitle">Build apps, dashboard widgets, and themes for Garwin AI.</p>
    </div>
    <a class="button button-secondary" href="/appzone">Back to AppZone</a>
</section>

<div class="admin-alert" role="status">
    Desktop executables cannot run in the browser. Reviewed static web packages and supported web-app launch packages are the AppZone package formats.
</div>

<?php if ($flashMessage !== null): ?>
    <div class="admin-alert <?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>

<section class="developer-payout-dashboard">
    <div class="admin-summary-card">
        <span class="eyebrow">AVAILABLE BALANCE</span>
        <strong>$<?= number_format((int) $availableBalance / 100, 2) ?></strong>
        <span>Minimum payout: $50.00</span>
    </div>
    <div class="admin-summary-card">
        <span class="eyebrow">PAYOUT DATES</span>
        <strong>1st &amp; 14th</strong>
        <span>Payments are scheduled monthly</span>
    </div>
    <div class="admin-summary-card">
        <span class="eyebrow">APPZONE FEE</span>
        <strong>12%</strong>
        <span>Developer receives 88%</span>
    </div>
</section>

<section class="admin-panel developer-company-profile">
    <div>
        <p class="eyebrow">DEVELOPER IDENTITY</p>
        <h2><?= $companyProfile === null ? 'Set up your company profile' : 'Developer company profile' ?></h2>
        <p>This profile is separate from your GarwinAI account profile and is shown with your AppZone listings.</p>
    </div>
    <form class="settings-form" method="post" action="/developer/company-profile">
        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
        <label>Company name <input type="text" name="company_name" maxlength="255" value="<?= e((string) ($companyProfile['company_name'] ?? '')) ?>" required></label>
        <label>Business address <textarea name="business_address" rows="3" maxlength="2000" required><?= e((string) ($companyProfile['business_address'] ?? '')) ?></textarea></label>
        <label>Support email <input type="email" name="support_email" maxlength="255" value="<?= e((string) ($companyProfile['support_email'] ?? '')) ?>"></label>
        <label>Support phone <input type="tel" name="support_phone" maxlength="40" value="<?= e((string) ($companyProfile['support_phone'] ?? '')) ?>"></label>
        <label>Company website <input type="url" name="website_url" maxlength="2048" placeholder="https://" value="<?= e((string) ($companyProfile['website_url'] ?? '')) ?>"></label>
        <p class="field-hint">Provide at least one support contact: email or phone.</p>
        <button class="button" type="submit">Save company profile</button>
    </form>
</section>

<section class="developer-dashboard">
    <div class="developer-dashboard-heading">
        <div><p class="eyebrow">YOUR DEVELOPER WORKSPACE</p><h2>AppZone dashboard</h2></div>
        <span class="field-hint">App code storage (sys_storage.sys): <?= number_format((int) $appCodeStorage['app_code_used_bytes'] / 107374182, 2) ?> / <?= number_format((int) $appCodeStorage['app_code_quota_bytes'] / 107374182, 2) ?> × 0.10 GB (up to 0.50 GB)</span>
    </div>
    <div class="developer-dashboard-cards">
        <article class="developer-dashboard-card">
            <p class="eyebrow">EARNINGS</p>
            <strong>$<?= number_format((int) $earnings['available_cents'] / 100, 2) ?></strong>
            <span>Available · $<?= number_format((int) $earnings['held_cents'] / 100, 2) ?> held · $<?= number_format((int) $earnings['paid_cents'] / 100, 2) ?> paid</span>
        </article>
        <article class="developer-dashboard-card">
            <p class="eyebrow">UPLOADED ITEMS</p>
            <strong><?= count($uploadedItems) ?></strong>
            <span>Apps, widgets, themes, plugins, and tools</span>
        </article>
        <article class="developer-dashboard-card">
            <p class="eyebrow">PAYOUTS</p>
            <strong><?= count($payouts) ?></strong>
            <span>Scheduled on the 1st and 14th</span>
        </article>
    </div>

    <div class="developer-dashboard-columns">
        <section class="developer-dashboard-panel">
            <h3>Your uploaded items <span><?= count($uploadedItems) ?></span></h3>
            <?php if ($uploadedItems === []): ?>
                <p class="appzone-empty-note">No AppZone items are associated with this developer account yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Item</th><th>Type</th><th>Version</th><th>Subscribers</th><th>Status</th><th>Updated</th></tr></thead>
                        <tbody><?php foreach ($uploadedItems as $item): ?>
                            <tr>
                                <td><?= e($item['name']) ?></td>
                                <td><?= e(ucfirst((string) $item['product_type'])) ?></td>
                                <td><?= e((string) $item['current_version']) ?></td>
                                <td><?= e((string) $item['subscriber_count']) ?></td>
                                <td><?= (int) $item['is_published'] === 1 ? 'Published' : 'Draft' ?></td>
                                <td><?= e(substr((string) $item['updated_at'], 0, 10)) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <section class="developer-dashboard-panel">
            <h3>Most subscribed</h3>
            <?php if ($mostSubscribedItems === []): ?>
                <p class="appzone-empty-note">Subscriber rankings will appear when items are published and subscribed to.</p>
            <?php else: ?>
                <ol class="developer-most-subscribed">
                    <?php foreach ($mostSubscribedItems as $item): ?>
                        <li><span><?= e($item['name']) ?> <small><?= e(ucfirst((string) $item['product_type'])) ?></small></span><strong><?= e((string) $item['subscriber_count']) ?></strong></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
        <section class="developer-dashboard-panel">
            <h3>Most recent</h3>
            <?php if ($uploadedItems === []): ?>
                <p class="appzone-empty-note">Recent releases will appear here.</p>
            <?php else: ?>
                <ol class="developer-most-subscribed">
                    <?php foreach (array_slice($uploadedItems, 0, 5) as $item): ?>
                        <li><span><?= e($item['name']) ?> <small><?= e((string) $item['current_version']) ?></small></span><time><?= e(substr((string) $item['updated_at'], 0, 10)) ?></time></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
        <section class="developer-dashboard-panel">
            <h3>Recent payouts</h3>
            <?php if ($payouts === []): ?>
                <p class="appzone-empty-note">No payouts are recorded yet.</p>
            <?php else: ?>
                <ol class="developer-most-subscribed">
                    <?php foreach (array_slice($payouts, 0, 5) as $payout): ?>
                        <li><span>$<?= number_format((int) $payout['amount_cents'] / 100, 2) ?> <small><?= e(ucfirst((string) $payout['status'])) ?></small></span><time><?= e(substr((string) $payout['scheduled_for'], 0, 10)) ?></time></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>
</section>

<section class="developer-payout-grid">
    <div class="developer-earnings">
        <p class="eyebrow">PAYOUT HISTORY</p>
        <h2>Payments</h2>
        <?php if ($payouts === []): ?>
            <p class="appzone-empty-note">No payouts have been scheduled yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead>
                    <tbody>
                    <?php foreach ($payouts as $payout): ?>
                        <tr>
                            <td><?= e(substr((string) $payout['scheduled_for'], 0, 10)) ?></td>
                            <td>$<?= number_format((int) $payout['amount_cents'] / 100, 2) ?></td>
                            <td><?= e(ucfirst((string) $payout['status'])) ?></td>
                            <td><?= e((string) ($payout['vendor_reference'] ?: 'Pending')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <form class="developer-payout-form admin-panel" method="post" action="/developer/payout-profile">
        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
        <div>
            <p class="eyebrow">DEVELOPER PAYOUTS</p>
            <h2><?= $developerProfile === null ? 'Set up banking and tax details' : 'Update payout and tax details' ?></h2>
        </div>

        <?php if ($developerProfile !== null): ?>
            <p class="developer-profile-status">W-9: <?= e(ucfirst((string) $developerProfile['w9_status'])) ?> · Agreement <?= e((string) $developerProfile['agreement_version']) ?> signed <?= e(substr((string) $developerProfile['agreement_signed_at'], 0, 10)) ?></p>
        <?php endif; ?>

        <label>Full payee name <input type="text" name="payee_name" maxlength="255" value="<?= e((string) ($developerProfile['payee_name'] ?? '')) ?>" required></label>
        <label>Bank name <input type="text" name="bank_name" maxlength="255" value="<?= e((string) ($developerProfile['bank_name'] ?? '')) ?>" required></label>
        <label>Routing number <input type="password" name="routing_number" inputmode="numeric" minlength="9" maxlength="9" autocomplete="off" placeholder="<?= $developerProfile === null ? '9 digits' : '••••' ?>" required></label>
        <label>Account number <input type="password" name="account_number" inputmode="numeric" minlength="4" maxlength="17" autocomplete="off" placeholder="<?= $developerProfile === null ? '4–17 digits' : '••••' ?>" required></label>

        <h3>W-9 tax information</h3>
        <label>Tax/payee legal name <input type="text" name="w9_tax_name" maxlength="255" value="<?= e((string) ($developerProfile['w9_tax_name'] ?? '')) ?>" required></label>
        <label>Tax classification
            <select name="w9_tax_classification" required>
                <?php foreach (['individual' => 'Individual', 'sole-proprietor' => 'Sole proprietor', 'llc' => 'LLC', 'corporation' => 'Corporation', 'partnership' => 'Partnership', 'other' => 'Other'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($developerProfile['w9_tax_classification'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>SSN or EIN <input type="password" name="w9_tax_id" inputmode="numeric" minlength="9" maxlength="11" autocomplete="off" placeholder="<?= $developerProfile === null ? '9 digits' : 'Saved securely' ?>" required></label>
        <label>Mailing address <textarea name="w9_address" maxlength="400" rows="3" required><?= e((string) ($developerProfile['w9_address'] ?? '')) ?></textarea></label>
        <label>W-9 certified signature name <input type="text" name="w9_signed_name" maxlength="255" value="<?= e((string) ($developerProfile['w9_signed_name'] ?? '')) ?>" required></label>
        <label class="checkbox-label"><input type="checkbox" name="certify_w9" value="1" required> I certify under penalty of perjury that my W-9 information is correct.</label>

        <h3>Developer agreement</h3>
        <div class="developer-terms"><?= nl2br(e($termsText)) ?></div>
        <label>Electronic signature name <input type="text" name="agreement_signed_name" maxlength="255" value="<?= e((string) ($developerProfile['agreement_signed_name'] ?? '')) ?>" required></label>
        <label class="checkbox-label"><input type="checkbox" name="agree_terms" value="1" required> I have read and agree to the <?= e($termsVersion) ?> terms.</label>
        <button class="button" type="submit"><?= $developerProfile === null ? 'Submit payout setup' : 'Save payout setup' ?></button>
    </form>
</section>

<article class="developer-guide" aria-label="Developer documentation">
    <?= $guideHtml ?>
</article>
