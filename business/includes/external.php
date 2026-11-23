<?php
/**
 * Audits you run yourself, without Stripe:
 *   - external: a prospect, audited from public information and our mystery-shop tests (no extension needed)
 *   - client:   a client you signed directly (invoice, contract); the team uses the extension like any paid audit
 *   - internal: your own team
 * An external audit becomes a client audit when they sign: same key, and the public findings stay as the "before".
 */

const AUDIT_TYPES = [
    'external' => 'External audit (prospect, public information)',
    'client'   => 'Client audit (signed directly, no Stripe)',
    'internal' => 'Internal (our own team)',
];

/** Things anyone can check from the outside. id => [station, label, how to check] */
const PUBLIC_CHECKS = [
    'pub_website_form' => ['lead_capture', 'Website contact or quote form',
        'Is there a clear form, phone number and call to action on the home page and on mobile?'],
    'pub_site_mobile'  => ['lead_capture', 'Website on a phone',
        'Open the site on a phone. Does it load in a few seconds and is the form easy to use?'],
    'pub_social'       => ['lead_capture', 'Social media activity',
        'When was the last post on their main channels? Do comments get answered?'],
    'pub_tracking'     => ['lead_capture', 'Website tracking and tools',
        'Analytics, ad pixels, and which CRM, booking or email tool the site runs on. (The website scan checks this.)'],
    'pub_ads'          => ['lead_capture', 'Ads they are running',
        'Meta Ad Library (facebook.com/ads/library) and Google Ads Transparency Center (adstransparency.google.com): are they running ads, and do the ads send people to a page with a form or just the home page?'],
    'pub_test_call'    => ['speed', 'Test phone call',
        'Call during business hours. Answered live? If voicemail, how long until a call back?'],
    'pub_test_dm'      => ['speed', 'Test DM or chat',
        'Send a question by Facebook or Instagram DM or website chat. How long until a reply?'],
    'pub_after_hours'  => ['speed', 'After-hours lead',
        'Submit the form or call after hours. Is there an instant text or email reply?'],
    'pub_email_dns'    => ['followup', 'Email setup (SPF / DMARC)',
        'Are SPF and DMARC set on their domain, so follow-up emails land in the inbox, not spam? (The website scan checks this.)'],
    'pub_booking'      => ['conversion', 'Online booking',
        'Can a new customer book a call or appointment online, without back-and-forth emails?'],
    'pub_gbp'          => ['retention', 'Google Business Profile',
        'Rating, number of reviews, and how many came in the last 90 days.'],
    'pub_review_reply' => ['retention', 'Replies to reviews',
        'Does the owner reply to Google reviews, especially the bad ones?'],
    'pub_compliance'   => ['onboarding', 'Public compliance basics',
        'Privacy policy, required licenses or disclosures for their industry shown on the site.'],
    'pub_license'      => ['onboarding', 'License lookup',
        'Is their license active? NMLS Consumer Access (nmlsconsumeraccess.org) for lenders, the state insurance department or NIPR for insurance, the state board for contractors, healthcare and real estate.'],
    'pub_jobs'         => ['delivery', 'Job postings',
        'Indeed, LinkedIn or their careers page: hiring a receptionist, admin, data entry or follow-up person usually means manual work an agent could take on.'],
    'pub_reputation'   => ['retention', 'Reputation and complaints',
        'BBB rating and complaints, Yelp, Facebook reviews. For lenders, funders and credit repair, also the CFPB complaint database (consumerfinance.gov/data-research/consumer-complaints).'],
];

/** What we found: good / needs work / broken / not checked. */
const PUBLIC_RESULTS = ['' => 'Not checked', 'ok' => 'Good', 'weak' => 'Needs work', 'broken' => 'Broken'];

function audit_type(int $licenseId): string
{
    $t = (string) (profile_data($licenseId)['audit_type'] ?? 'client');
    return isset(AUDIT_TYPES[$t]) ? $t : 'client';
}

function is_external_audit(int $licenseId): bool
{
    return audit_type($licenseId) === 'external';
}

/** Create a key without a Stripe payment. Returns the new license row. */
function create_manual_license(string $email, string $company, string $planKey, int $days, string $type): array
{
    $plan = plan_info($planKey);
    if ($plan === null || !isset(AUDIT_TYPES[$type])) {
        throw new InvalidArgumentException('Unknown plan or audit type.');
    }
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Please enter a valid email.');
    }
    $days = max(1, min(365, $days));
    $now  = now_iso();
    $pdo  = db();
    $ref  = 'manual_' . bin2hex(random_bytes(12));
    for ($attempt = 0; $attempt < 5; $attempt++) {
        try {
            $pdo->prepare('INSERT INTO licenses
                (license_key, email, company, status, stripe_session_id, plan, seats, access_until, monitor_status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([generate_license_key(), $email, mb_substr(trim($company), 0, 255), 'active', $ref, $planKey,
                    (int) $plan['people'], gmdate('Y-m-d\TH:i:s\Z', time() + $days * 86400), 'none', $now, $now]);
            break;
        } catch (PDOException $e) {
            if ($attempt === 4) {
                throw $e;
            }
        }
    }
    $find = $pdo->prepare('SELECT * FROM licenses WHERE stripe_session_id = ?');
    $find->execute([$ref]);
    $license = $find->fetch();
    write_profile_data((int) $license['id'], ['audit_type' => $type, 'company' => mb_substr(trim($company), 0, 255)]);
    return $license;
}

function load_public(int $licenseId): array
{
    $p = profile_data($licenseId)['public'] ?? [];
    return is_array($p) ? $p : [];
}

function save_public(int $licenseId, array $post): void
{
    $out = load_public($licenseId);
    foreach (PUBLIC_CHECKS as $id => $_) {
        $result = (string) ($post['pub_result_' . $id] ?? '');
        if (!array_key_exists($result, PUBLIC_RESULTS)) {
            continue;
        }
        $note = trim(mb_substr((string) ($post['pub_note_' . $id] ?? ''), 0, 300));
        $same = ($out[$id]['result'] ?? '') === $result && ($out[$id]['note'] ?? '') === $note;
        $out[$id] = [
            'result' => $result,
            'note'   => $note,
            'date'   => $same ? ($out[$id]['date'] ?? now_iso()) : now_iso(),
        ];
        if ($same && !empty($post['_keep_scan_' . $id])) {
            $out[$id]['from_scan'] = true; // unchanged scan result: the next scan may refresh it
        }
    }
    $out['_summary'] = trim(mb_substr((string) ($post['pub_summary'] ?? ''), 0, 2000));
    write_profile_data($licenseId, array_merge(profile_data($licenseId), ['public' => $out]));
}

/** Station notes from the public checks: [station => [[level, text, source]]]. */
function public_findings(array $public): array
{
    $st = [];
    foreach (PUBLIC_CHECKS as $id => [$station, $label]) {
        $r = $public[$id] ?? null;
        if (!$r || ($r['result'] ?? '') === '') {
            continue;
        }
        $st[$station][] = [
            'level'  => $r['result'],
            'text'   => $label . ': ' . PUBLIC_RESULTS[$r['result']] . (($r['note'] ?? '') !== '' ? '. ' . $r['note'] : '.'),
            'source' => 'public',
        ];
    }
    return $st;
}

function public_prompt_text(array $public): string
{
    $lines = [];
    foreach (PUBLIC_CHECKS as $id => [$station, $label]) {
        $r = $public[$id] ?? null;
        if ($r && (($r['result'] ?? '') !== '' || ($r['note'] ?? '') !== '')) {
            $lines[] = '- ' . (stations()[$station]['title'] ?? $station) . ' / ' . $label . ': '
                . (($r['result'] ?? '') !== '' ? PUBLIC_RESULTS[$r['result']] : 'Info')
                . (($r['note'] ?? '') !== '' ? ' (' . $r['note'] . ')' : '');
        }
    }
    if (($public['_summary'] ?? '') !== '') {
        $lines[] = '- Our notes: ' . str_replace("\n", ' / ', (string) $public['_summary']);
    }
    return $lines ? implode("\n", $lines) : '- (No public checks recorded.)';
}

/** Label for a journey note by where it came from. */
function note_source_label(array $note): string
{
    return ($note['source'] ?? 'crm') === 'public' ? 'Public check' : 'From your CRM';
}

/** Email a manually created key (client or internal audits). */
function notify_manual_license(array $license): void
{
    $brand = (string) cfg('brand_name');
    $ext   = (string) cfg_opt('extension_url', '');
    send_mail(
        $license['email'],
        "Your $brand Workflow Shadow Audit key",
        "Your key for " . ($license['company'] ?: 'your company') . ":\n\n    {$license['license_key']}\n\n"
        . "It works for up to {$license['seats']} people until " . format_date($license['access_until']) . ".\n\n"
        . "1. Each person adds the Workflow Shadow Audit extension to Chrome" . ($ext !== '' ? " ($ext)" : ' (we will send you the install file)') . ",\n"
        . "   clicks \"Have a team key?\", pastes this key and turns tracking on.\n"
        . "2. Everyone works normally for a few days, then clicks \"Send to my Business Portal\".\n"
        . "3. Open your Business Portal: " . site_url('portal.php') . " — enter this email and we'll send you a sign-in link.\n\n"
        . "The key works in the extension only; it doesn't open your portal.\n\n— $brand\n"
    );
}
