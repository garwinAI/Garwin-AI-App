<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ApiSecretCipher;
use App\Services\AppZonePackageStorage;
use App\Support\Csrf;
use PDO;
use RuntimeException;

final class DeveloperController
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

        $guidePath = dirname(__DIR__, 3) . '/docs/developer-platform.md';
        $markdown = file_get_contents($guidePath);
        if (!is_string($markdown)) {
            throw new RuntimeException('Developer documentation could not be loaded.');
        }

        $pdo = app_db();
        $now = gmdate('Y-m-d H:i:s');
        $pdo->prepare(
            'UPDATE appzone_transactions SET status = \'available\'
             WHERE developer_user_id = :user_id AND status = \'held\' AND eligible_at <= :now'
        )->execute(['user_id' => $user['id'], 'now' => $now]);
        $profile = $pdo->prepare('SELECT * FROM developer_profiles WHERE user_id = :user_id');
        $profile->execute(['user_id' => $user['id']]);
        $developerProfile = $profile->fetch(PDO::FETCH_ASSOC);
        if ($developerProfile === false) {
            $developerProfile = null;
        }

        $balance = $pdo->prepare(
            'SELECT COALESCE(SUM(net_cents), 0) FROM appzone_transactions
             WHERE developer_user_id = :user_id
               AND status = \'available\''
        );
        $balance->execute(['user_id' => $user['id']]);
        $availableBalance = (int) $balance->fetchColumn();

        $payouts = $pdo->prepare(
            'SELECT id, amount_cents, status, scheduled_for, paid_at, vendor_reference
             FROM appzone_payouts WHERE developer_user_id = :user_id
             ORDER BY created_at DESC, id DESC LIMIT 20'
        );
        $payouts->execute(['user_id' => $user['id']]);

        $companyStatement = $pdo->prepare(
            'SELECT * FROM developer_company_profiles WHERE user_id = :user_id'
        );
        $companyStatement->execute(['user_id' => $user['id']]);
        $companyProfile = $companyStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        $itemsStatement = $pdo->prepare(
            'SELECT i.id, i.name, i.product_type, i.current_version, i.is_published, i.created_at,
                    i.updated_at, COUNT(s.user_id) AS subscriber_count
             FROM appzone_items i
             LEFT JOIN appzone_subscriptions s ON s.app_id = i.id
             WHERE i.developer_user_id = :user_id
             GROUP BY i.id, i.name, i.product_type, i.current_version, i.is_published, i.created_at, i.updated_at
             ORDER BY i.updated_at DESC, i.id DESC'
        );
        $itemsStatement->execute(['user_id' => $user['id']]);
        $uploadedItems = $itemsStatement->fetchAll(PDO::FETCH_ASSOC);

        $mostSubscribedStatement = $pdo->prepare(
            'SELECT i.id, i.name, i.product_type, COUNT(s.user_id) AS subscriber_count
             FROM appzone_items i
             LEFT JOIN appzone_subscriptions s ON s.app_id = i.id
             WHERE i.developer_user_id = :user_id
             GROUP BY i.id, i.name, i.product_type
             ORDER BY subscriber_count DESC, i.name ASC LIMIT 5'
        );
        $mostSubscribedStatement->execute(['user_id' => $user['id']]);

        $earningStatement = $pdo->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN status = \'held\' THEN net_cents ELSE 0 END), 0) AS held_cents,
                COALESCE(SUM(CASE WHEN status = \'available\' THEN net_cents ELSE 0 END), 0) AS available_cents,
                COALESCE(SUM(CASE WHEN status = \'paid\' THEN net_cents ELSE 0 END), 0) AS paid_cents
             FROM appzone_transactions WHERE developer_user_id = :user_id'
        );
        $earningStatement->execute(['user_id' => $user['id']]);

        $codeStorageStatement = $pdo->prepare(
            'SELECT app_code_used_bytes, app_code_quota_bytes FROM storage_accounts WHERE user_id = :user_id'
        );
        $codeStorageStatement->execute(['user_id' => $user['id']]);

        render('developer/index', [
            'title' => 'Developer App',
            'user' => $user,
            'guideHtml' => $this->renderMarkdown($markdown),
            'developerProfile' => $developerProfile,
            'availableBalance' => $availableBalance,
            'payouts' => $payouts->fetchAll(PDO::FETCH_ASSOC),
            'companyProfile' => $companyProfile,
            'uploadedItems' => $uploadedItems,
            'mostSubscribedItems' => $mostSubscribedStatement->fetchAll(PDO::FETCH_ASSOC),
            'earnings' => $earningStatement->fetch(PDO::FETCH_ASSOC),
            'appCodeStorage' => $codeStorageStatement->fetch(PDO::FETCH_ASSOC) ?: [
                'app_code_used_bytes' => 0,
                'app_code_quota_bytes' => AppZonePackageStorage::MIN_QUOTA_BYTES,
            ],
            'termsVersion' => 'GarwinAI-AppZone-Developer-Terms-v1',
            'termsText' => $this->developerTerms(),
            'flashMessage' => take_flash_message(),
        ]);
    }

    public function saveCompanyProfile(): void
    {
        $user = $this->requireWorkspaceUser();
        $token = $_POST['_token'] ?? null;
        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            render('error', ['title' => 'Request expired', 'message' => 'Refresh the page and try again.'], 419);
            return;
        }

        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $address = trim((string) ($_POST['business_address'] ?? ''));
        $supportEmail = trim((string) ($_POST['support_email'] ?? ''));
        $supportPhone = trim((string) ($_POST['support_phone'] ?? ''));
        $website = trim((string) ($_POST['website_url'] ?? ''));

        if (mb_strlen($companyName) < 2 || mb_strlen($companyName) > 255 || mb_strlen($address) < 5
            || mb_strlen($address) > 2000
            || ($supportEmail === '' && $supportPhone === '')
            || ($supportEmail !== '' && (mb_strlen($supportEmail) > 255 || filter_var($supportEmail, FILTER_VALIDATE_EMAIL) === false))
            || ($supportPhone !== '' && !preg_match('/\A\+?[0-9(). -]{7,40}\z/', $supportPhone))
            || ($website !== '' && !$this->isValidHttpsUrl($website))) {
            set_flash_message('error', 'Enter a company name, business address, and at least one valid support contact.');
            redirect('/developer');
        }

        $pdo = app_db();
        $now = gmdate('Y-m-d H:i:s');
        $sql = 'INSERT INTO developer_company_profiles
            (user_id, company_name, business_address, support_email, support_phone, website_url, created_at, updated_at)
            VALUES (:user_id, :company_name, :business_address, :support_email, :support_phone, :website_url, :created_at, :updated_at)';
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql .= ' ON DUPLICATE KEY UPDATE company_name = VALUES(company_name),
                business_address = VALUES(business_address), support_email = VALUES(support_email),
                support_phone = VALUES(support_phone), website_url = VALUES(website_url), updated_at = VALUES(updated_at)';
        } else {
            $sql .= ' ON CONFLICT (user_id) DO UPDATE SET company_name = excluded.company_name,
                business_address = excluded.business_address, support_email = excluded.support_email,
                support_phone = excluded.support_phone, website_url = excluded.website_url, updated_at = excluded.updated_at';
        }
        $pdo->prepare($sql)->execute([
            'user_id' => $user['id'],
            'company_name' => $companyName,
            'business_address' => $address,
            'support_email' => $supportEmail !== '' ? $supportEmail : null,
            'support_phone' => $supportPhone !== '' ? $supportPhone : null,
            'website_url' => $website !== '' ? $website : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        set_flash_message('success', 'Developer company profile saved separately from your user account profile.');
        redirect('/developer');
    }

    private function isValidHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && is_string(parse_url($url, PHP_URL_HOST));
    }

    public function savePayoutProfile(): void
    {
        $user = $this->requireWorkspaceUser();
        $token = $_POST['_token'] ?? null;
        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            render('error', ['title' => 'Request expired', 'message' => 'Refresh the page and try again.'], 419);
            return;
        }

        $payeeName = trim((string) ($_POST['payee_name'] ?? ''));
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));
        $routingNumber = trim((string) ($_POST['routing_number'] ?? ''));
        $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
        $taxName = trim((string) ($_POST['w9_tax_name'] ?? ''));
        $taxClassification = trim((string) ($_POST['w9_tax_classification'] ?? ''));
        $taxId = trim((string) ($_POST['w9_tax_id'] ?? ''));
        $taxAddress = trim((string) ($_POST['w9_address'] ?? ''));
        $signedName = trim((string) ($_POST['w9_signed_name'] ?? ''));
        $agreementSignedName = trim((string) ($_POST['agreement_signed_name'] ?? ''));

        if (mb_strlen($payeeName) < 2 || mb_strlen($bankName) < 2
            || !preg_match('/\A\d{9}\z/', $routingNumber)
            || !preg_match('/\A\d{4,17}\z/', $accountNumber)
            || mb_strlen($taxName) < 2 || mb_strlen($taxAddress) < 5
            || !preg_match('/\A\d{9}\z/', preg_replace('/[^0-9]/', '', $taxId) ?? '')
            || mb_strlen($signedName) < 2
            || $agreementSignedName === '' || !isset($_POST['certify_w9']) || !isset($_POST['agree_terms'])) {
            set_flash_message('error', 'Complete bank, W-9 certification, and developer terms fields with valid values.');
            redirect('/developer');
        }

        $classifications = ['individual', 'sole-proprietor', 'llc', 'corporation', 'partnership', 'other'];
        if (!in_array(strtolower($taxClassification), $classifications, true)) {
            set_flash_message('error', 'Choose a valid W-9 tax classification.');
            redirect('/developer');
        }

        $taxIdDigits = preg_replace('/[^0-9]/', '', $taxId) ?? '';
        $now = gmdate('Y-m-d H:i:s');
        $cipher = new ApiSecretCipher();
        if (!$cipher->isConfigured()) {
            set_flash_message('error', 'GarwinAI banking encryption is not configured. Contact support.');
            redirect('/developer');
        }

        $bankCredentials = $cipher->encrypt(json_encode([
            'routing_number' => $routingNumber,
            'account_number' => $accountNumber,
        ], JSON_THROW_ON_ERROR));
        $encryptedTaxId = $cipher->encrypt($taxIdDigits);

        $pdo = app_db();
        $insertColumns = 'INSERT INTO developer_profiles
             (user_id, payee_name, bank_name, routing_last4, account_last4, bank_credentials_encrypted,
              w9_tax_name, w9_tax_classification, w9_tax_id_encrypted, w9_address,
              w9_signed_name, w9_signed_at, w9_status, agreement_version,
              agreement_signed_name, agreement_signed_at, created_at, updated_at)
             VALUES
             (:user_id, :payee_name, :bank_name, :routing_last4, :account_last4, :bank_credentials_encrypted,
              :w9_tax_name, :w9_tax_classification, :w9_tax_id_encrypted, :w9_address,
              :w9_signed_name, :w9_signed_at, \'submitted\', :agreement_version,
              :agreement_signed_name, :agreement_signed_at, :created_at, :updated_at)';
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $insertColumns .= '
             ON DUPLICATE KEY UPDATE
              payee_name = VALUES(payee_name),
              bank_name = VALUES(bank_name),
              routing_last4 = VALUES(routing_last4),
              account_last4 = VALUES(account_last4),
              bank_credentials_encrypted = VALUES(bank_credentials_encrypted),
              w9_tax_name = VALUES(w9_tax_name),
              w9_tax_classification = VALUES(w9_tax_classification),
              w9_tax_id_encrypted = VALUES(w9_tax_id_encrypted),
              w9_address = VALUES(w9_address),
              w9_signed_name = VALUES(w9_signed_name),
              w9_signed_at = VALUES(w9_signed_at),
              w9_status = \'submitted\',
              agreement_version = VALUES(agreement_version),
              agreement_signed_name = VALUES(agreement_signed_name),
              agreement_signed_at = VALUES(agreement_signed_at),
              updated_at = VALUES(updated_at)';
        } else {
            $insertColumns .= '
             ON CONFLICT (user_id) DO UPDATE SET
              payee_name = excluded.payee_name,
              bank_name = excluded.bank_name,
              routing_last4 = excluded.routing_last4,
              account_last4 = excluded.account_last4,
              bank_credentials_encrypted = excluded.bank_credentials_encrypted,
              w9_tax_name = excluded.w9_tax_name,
              w9_tax_classification = excluded.w9_tax_classification,
              w9_tax_id_encrypted = excluded.w9_tax_id_encrypted,
              w9_address = excluded.w9_address,
              w9_signed_name = excluded.w9_signed_name,
              w9_signed_at = excluded.w9_signed_at,
              w9_status = \'submitted\',
              agreement_version = excluded.agreement_version,
              agreement_signed_name = excluded.agreement_signed_name,
              agreement_signed_at = excluded.agreement_signed_at,
              updated_at = excluded.updated_at';
        }
        $profile = $pdo->prepare($insertColumns);
        $profile->execute([
            'user_id' => $user['id'],
            'payee_name' => mb_substr($payeeName, 0, 255),
            'bank_name' => mb_substr($bankName, 0, 255),
            'routing_last4' => substr($routingNumber, -4),
            'account_last4' => substr($accountNumber, -4),
            'bank_credentials_encrypted' => $bankCredentials,
            'w9_tax_name' => mb_substr($taxName, 0, 255),
            'w9_tax_classification' => strtolower($taxClassification),
            'w9_tax_id_encrypted' => $encryptedTaxId,
            'w9_address' => mb_substr($taxAddress, 0, 400),
            'w9_signed_name' => mb_substr($signedName, 0, 255),
            'w9_signed_at' => $now,
            'agreement_version' => 'GarwinAI-AppZone-Developer-Terms-v1',
            'agreement_signed_name' => mb_substr($agreementSignedName, 0, 255),
            'agreement_signed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        set_flash_message('success', 'Payout, W-9, and developer agreement information submitted.');
        redirect('/developer');
    }

    private function requireWorkspaceUser(): array
    {
        $user = current_user();
        if ($user === null) {
            redirect('/login');
        }
        if ($user['is_admin']) {
            redirect('/admin');
        }
        return $user;
    }

    private function developerTerms(): string
    {
        return <<<'TERMS'
GarwinAI, LLC AppZone Developer Terms v1

1. Developer eligibility and account. The developer must provide accurate identity, banking, tax, and contact information and keep it current.
2. Listing content. Developer represents that submitted software and information are authorized, lawful, non-infringing, and accurately described.
3. AppZone fee. GarwinAI retains 12% of each verified paid AppZone sale. The developer receives 88% of the gross sale amount, excluding refunds, chargebacks, taxes, and payment-provider reversals.
4. Holding period. Net developer earnings become eligible 14 calendar days after the verified sale.
5. Payout schedule. Eligible balances are paid on the 1st and 14th of each month when the developer's available balance is at least $50.00. GarwinAI may process payments in batches and hold or reverse payments for fraud, disputes, legal requirements, or invalid payment details.
6. Payment information. GarwinAI may securely store and encrypt payment and tax information. The developer authorizes payments to the named account and is responsible for account accuracy and third-party fees.
7. W-9 and tax. The developer submits required tax information and certifies that it is correct. GarwinAI may request corrections and issue required tax forms.
8. Refunds and disputes. Refunded or reversed sales are deducted before future payout eligibility.
9. Activation and removal. GarwinAI may review, suspend, or remove content that violates law, security rules, these terms, or user safety requirements.
10. Termination. Either party may end participation; approved refunds and undisputed earned balances remain subject to these terms.
11. Acceptance. Electronic signature and date constitute acceptance of this version.
TERMS;
    }

    private function renderMarkdown(string $markdown): string
    {
        $html = '';
        $paragraph = [];
        $inList = false;
        $inCode = false;
        $codeLines = [];

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (str_starts_with($line, '```')) {
                if ($inCode) {
                    $html .= '<pre><code>' . e(implode("\n", $codeLines)) . '</code></pre>';
                    $codeLines = [];
                    $inCode = false;
                } else {
                    $this->flushParagraph($html, $paragraph);
                    if ($inList) {
                        $html .= '</ul>';
                        $inList = false;
                    }
                    $inCode = true;
                }
                continue;
            }

            if ($inCode) {
                $codeLines[] = $line;
                continue;
            }

            if (preg_match('/\A(#{1,3})\s+(.+)\z/', $line, $heading) === 1) {
                $this->flushParagraph($html, $paragraph);
                if ($inList) {
                    $html .= '</ul>';
                    $inList = false;
                }
                $level = strlen($heading[1]);
                $html .= '<h' . $level . '>' . $this->renderInline($heading[2]) . '</h' . $level . '>';
                continue;
            }

            if (preg_match('/\A-\s+(.+)\z/', $line, $listItem) === 1) {
                $this->flushParagraph($html, $paragraph);
                if (!$inList) {
                    $html .= '<ul>';
                    $inList = true;
                }
                $html .= '<li>' . $this->renderInline($listItem[1]) . '</li>';
                continue;
            }

            if (trim($line) === '') {
                $this->flushParagraph($html, $paragraph);
                if ($inList) {
                    $html .= '</ul>';
                    $inList = false;
                }
                continue;
            }

            $paragraph[] = trim($line);
        }

        if ($inCode) {
            $html .= '<pre><code>' . e(implode("\n", $codeLines)) . '</code></pre>';
        }
        $this->flushParagraph($html, $paragraph);
        if ($inList) {
            $html .= '</ul>';
        }

        return $html;
    }

    /** @param list<string> $paragraph */
    private function flushParagraph(string &$html, array &$paragraph): void
    {
        if ($paragraph !== []) {
            $html .= '<p>' . $this->renderInline(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        }
    }

    private function renderInline(string $text): string
    {
        $parts = preg_split('/(`[^`]+`|\*\*[^*]+\*\*)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';
        foreach ($parts as $part) {
            if (str_starts_with($part, '`') && str_ends_with($part, '`')) {
                $html .= '<code>' . e(substr($part, 1, -1)) . '</code>';
            } elseif (str_starts_with($part, '**') && str_ends_with($part, '**')) {
                $html .= '<strong>' . e(substr($part, 2, -2)) . '</strong>';
            } else {
                $html .= e($part);
            }
        }

        return $html;
    }
}
