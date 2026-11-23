<?php
/**
 * Website scan: reads a business's public website (home page plus a few key pages) the way a visitor would,
 * and checks the basics a new customer runs into: contact form, phone, booking, chat, phone-friendly pages,
 * https, privacy policy, social links, page speed on a phone, and email setup (SPF / DMARC) on the domain.
 * Read-only. Run from admin when it's time (start of an audit, then monthly). Results pre-fill Public findings;
 * anything your team typed in by hand is never overwritten.
 */

const SCAN_BOOKING = [
    'calendly.com' => 'Calendly', 'acuityscheduling.com' => 'Acuity', 'as.me' => 'Acuity', 'leadconnectorhq.com/widget/booking' => 'GoHighLevel calendar',
    'msgsndr.com' => 'GoHighLevel', 'link.clients' => 'GoHighLevel', 'squareup.com/appointments' => 'Square Appointments', 'square.site/book' => 'Square Appointments',
    'vagaro.com' => 'Vagaro', 'zocdoc.com' => 'Zocdoc', 'setmore.com' => 'Setmore', 'booksy.com' => 'Booksy', 'mindbodyonline.com' => 'Mindbody',
    'janeapp.com' => 'Jane', 'schedulicity.com' => 'Schedulicity', 'housecallpro.com' => 'Housecall Pro', 'getjobber.com' => 'Jobber',
    'servicetitan.com' => 'ServiceTitan', 'youcanbook.me' => 'YouCanBookMe', 'tidycal.com' => 'TidyCal', 'savvycal.com' => 'SavvyCal',
    'hubspot.com/meetings' => 'HubSpot Meetings', 'meetings.hubspot.com' => 'HubSpot Meetings', 'cal.com' => 'Cal.com', 'opentable.com' => 'OpenTable',
    'nexhealth.com' => 'NexHealth', 'localmed.com' => 'LocalMed', 'weave' => 'Weave',
];
const SCAN_CHAT = [
    'widgets.leadconnectorhq.com' => 'GoHighLevel chat', 'intercom' => 'Intercom', 'drift.com' => 'Drift', 'tawk.to' => 'Tawk.to',
    'livechatinc.com' => 'LiveChat', 'js.hs-scripts.com' => 'HubSpot chat', 'podium' => 'Podium', 'birdeye' => 'Birdeye',
    'zdassets.com' => 'Zendesk chat', 'tidio' => 'Tidio', 'crisp.chat' => 'Crisp', 'olark' => 'Olark', 'freshchat' => 'Freshchat',
    'smartsupp' => 'Smartsupp', 'gorgias' => 'Gorgias',
];
const SCAN_TECH = [
    'googletagmanager.com' => 'Google Tag Manager', 'google-analytics.com' => 'Google Analytics', 'gtag(' => 'Google Analytics',
    'googleadservices.com' => 'Google Ads tag', 'connect.facebook.net' => 'Meta Pixel', 'fbq(' => 'Meta Pixel',
    'analytics.tiktok.com' => 'TikTok Pixel', 'clarity.ms' => 'Microsoft Clarity', 'hotjar' => 'Hotjar',
    'leadconnectorhq' => 'GoHighLevel', 'msgsndr' => 'GoHighLevel', 'js.hs-scripts.com' => 'HubSpot', 'hsforms' => 'HubSpot',
    'list-manage.com' => 'Mailchimp', 'klaviyo' => 'Klaviyo', 'activecampaign' => 'ActiveCampaign', 'pardot' => 'Salesforce',
    'zohopublic' => 'Zoho', 'wp-content' => 'WordPress', 'wixstatic' => 'Wix', 'squarespace' => 'Squarespace',
    'cdn.shopify.com' => 'Shopify', 'webflow' => 'Webflow', 'godaddy' => 'GoDaddy site builder', 'recaptcha' => 'reCAPTCHA',
];
const SCAN_ANALYTICS = ['Google Tag Manager', 'Google Analytics', 'Microsoft Clarity', 'Hotjar'];

const SCAN_SOCIAL = [
    'facebook.com' => 'Facebook', 'instagram.com' => 'Instagram', 'linkedin.com' => 'LinkedIn', 'tiktok.com' => 'TikTok',
    'youtube.com' => 'YouTube', 'twitter.com' => 'X', 'x.com' => 'X', 'pinterest.com' => 'Pinterest', 'yelp.com' => 'Yelp',
];

/**
 * Public IPv4 addresses for this URL's host, or null if it is not a public http(s) address.
 * With scan_allow_private (local testing only) returns [] and nothing is checked.
 */
function scan_public_ips(string $url): ?array
{
    $p = parse_url($url);
    if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
        return null;
    }
    if (cfg_opt('scan_allow_private', false)) {
        return [];
    }
    $host = trim($p['host'], '[]');
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips = [$host];
    } else {
        $ips = gethostbynamel($host) ?: [];
    }
    if (!$ips) {
        return null;
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
    }
    return $ips;
}

function scan_url_allowed(string $url): bool
{
    return scan_public_ips($url) !== null;
}

/**
 * GET one page. Redirects are followed by hand (up to 4), and every hop is checked and pinned to the
 * public IPv4 address we checked, so a redirect or a DNS change can't reach an internal address.
 * Returns [status, final url, html, milliseconds] or null.
 */
function scan_fetch(string $url): ?array
{
    $t = microtime(true);
    for ($hop = 0; $hop <= 4; $hop++) {
        $ips = scan_public_ips($url);
        if ($ips === null) {
            return null;
        }
        $p = parse_url($url);
        $port = (int) ($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        $ch = curl_init($url);
        $body = '';
        $opts = [
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT  => 6,
            CURLOPT_TIMEOUT         => 15,
            CURLOPT_USERAGENT       => 'Mozilla/5.0 (compatible; WorkflowShadowAudit-SiteCheck/1.0)',
            CURLOPT_HTTPHEADER      => ['Accept: text/html,application/xhtml+xml'],
            CURLOPT_HEADER          => false,
            CURLOPT_WRITEFUNCTION   => function ($ch, $chunk) use (&$body) {
                $body .= $chunk;
                return strlen($body) > 2_000_000 ? 0 : strlen($chunk); // stop after 2 MB
            },
        ];
        if ($ips) {
            $opts[CURLOPT_RESOLVE] = [$p['host'] . ':' . $port . ':' . $ips[0]];
            $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        if ($status === 0) {
            return null;
        }
        if ($status >= 300 && $status < 400 && $next !== '') {
            $url = scan_abs($next, $url);
            continue;
        }
        return [$status, $url, $body, (int) round((microtime(true) - $t) * 1000)];
    }
    return null; // too many redirects
}

function scan_abs(string $href, string $base): string
{
    if (preg_match('#^https?://#i', $href)) {
        return $href;
    }
    $b = parse_url($base);
    $root = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');
    if (str_starts_with($href, '//')) {
        return $b['scheme'] . ':' . $href;
    }
    if (str_starts_with($href, '/')) {
        return $root . $href;
    }
    $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/');
    return $root . $dir . $href;
}

/** Run the scan. $url can be "example.com" or a full address. */
function website_scan(string $url): array
{
    @set_time_limit(150);
    $url = trim($url);
    if ($url !== '' && !preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    $out = ['url' => $url, 'scanned_at' => gmdate('c'), 'ok' => false, 'pages' => [], 'errors' => []];
    $home = scan_fetch($url);
    if (!$home && str_starts_with($url, 'https://')) {
        $home = scan_fetch('http://' . substr($url, 8)); // some small sites still have no https
    }
    if (!$home || $home[0] >= 400) {
        $out['errors'][] = $home ? 'The website answered with error ' . $home[0] . '.' : 'Could not reach the website.';
        return $out;
    }
    [$status, $final, $html, $ms] = $home;
    $out['ok'] = true;
    $out['final_url'] = $final;
    $out['https'] = str_starts_with(strtolower($final), 'https://');
    $out['load_ms'] = $ms;
    $host = strtolower((string) parse_url($final, PHP_URL_HOST));

    // Find a few key pages on the same site.
    $pages = [$final => $html];
    $wanted = [];
    if (preg_match_all('#<a\b[^>]*href=["\']([^"\'\#]+)["\'][^>]*>(.*?)</a>#is', $html, $m, PREG_SET_ORDER)) {
        foreach ($m as [, $href, $text]) {
            $abs = scan_abs(html_entity_decode($href), $final);
            if (strtolower((string) parse_url($abs, PHP_URL_HOST)) !== $host) {
                continue;
            }
            if (preg_match('#contact|book|schedul|appointment|quote|estimate|privacy|get-started#i', $href . ' ' . strip_tags($text))) {
                $wanted[$abs] = true;
            }
        }
    }
    foreach (array_slice(array_keys($wanted), 0, 5) as $u) {
        if (isset($pages[$u])) {
            continue;
        }
        $r = scan_fetch($u);
        if ($r && $r[0] < 400) {
            $pages[$r[1]] = $r[2];
        }
    }
    $out['pages'] = array_keys($pages);
    $all = implode("\n", $pages);
    $lower = strtolower($all);

    $out['viewport'] = (bool) preg_match('#<meta[^>]+name=["\']viewport["\']#i', $html);
    $out['forms'] = 0;
    foreach ($pages as $p) {
        // Count real lead forms: a form with a visible text or email field (search boxes alone don't count).
        if (preg_match_all('#<form\b.*?</form>#is', $p, $fm)) {
            foreach ($fm[0] as $f) {
                if (preg_match('#type=["\']?(email|tel)|<textarea|name=["\']?(name|email|phone|message)#i', $f)) {
                    $out['forms']++;
                }
            }
        }
        if (preg_match('#(hsforms|jotform|typeform|wufoo|gravityforms|wpforms|formstack|leadconnectorhq\.com/widget/form|msgsndr\.com.*form)#i', $p)) {
            $out['forms']++;
        }
    }
    preg_match_all('#href=["\']tel:([^"\']+)#i', $all, $tel);
    $out['click_to_call'] = count(array_unique($tel[1] ?? [])) > 0;
    $text = html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $all)));
    $out['phone_shown'] = (bool) preg_match('#(\+?1[\s.-]?)?\(?\b[2-9]\d{2}\)?[\s.-]?\d{3}[\s.-]?\d{4}\b#', $text) || $out['click_to_call'];
    $out['booking'] = array_values(array_unique(array_filter(array_map(fn($k) => str_contains($lower, $k) ? SCAN_BOOKING[$k] : null, array_keys(SCAN_BOOKING)))));
    $out['chat'] = array_values(array_unique(array_filter(array_map(fn($k) => str_contains($lower, $k) ? SCAN_CHAT[$k] : null, array_keys(SCAN_CHAT)))));
    $out['socials'] = array_values(array_unique(array_filter(array_map(fn($k) => preg_match('#https?://(www\.)?' . preg_quote($k, '#') . '/[a-z0-9_.-]+#i', $all) ? SCAN_SOCIAL[$k] : null, array_keys(SCAN_SOCIAL)))));
    $out['tech'] = array_values(array_unique(array_filter(array_map(fn($k) => str_contains($lower, $k) ? SCAN_TECH[$k] : null, array_keys(SCAN_TECH)))));
    $out['nmls'] = (bool) preg_match('#\bNMLS\s*(?:\#|ID|No\.?)?\s*:?\s*\d{3,}#i', $text);
    $out['license_no'] = (bool) preg_match('#\b(?:Lic(?:ense)?\.?|CA DRE|DRE)\s*(?:\#|No\.?|Number)\s*:?\s*[A-Z0-9-]{4,}#i', $text);
    $out['privacy'] = (bool) preg_match('#privacy[\s-]*(policy|notice)?#i', $text . ' ' . implode(' ', array_keys($pages)));
    $out['terms'] = (bool) preg_match('#terms (of (service|use)|and conditions)|terms-(of|and)#i', $text . ' ' . implode(' ', array_keys($pages)));

    // Email setup on the domain: follow-up emails from a domain without SPF / DMARC often land in spam.
    $domain = preg_replace('#^www\.#', '', $host);
    $out['email_dns'] = ['mx' => null, 'spf' => null, 'dmarc' => null];
    if (function_exists('dns_get_record') && $domain !== '' && !filter_var($domain, FILTER_VALIDATE_IP)) {
        $mx = @dns_get_record($domain, DNS_MX);
        $txt = @dns_get_record($domain, DNS_TXT) ?: [];
        $dm = @dns_get_record('_dmarc.' . $domain, DNS_TXT) ?: [];
        $out['email_dns']['mx'] = $mx === false ? null : (bool) $mx;
        $out['email_dns']['spf'] = (bool) array_filter($txt, fn($r) => str_starts_with(strtolower($r['txt'] ?? ''), 'v=spf1'));
        $policy = null;
        foreach ($dm as $r) {
            if (preg_match('#v=DMARC1.*?p=(\w+)#i', $r['txt'] ?? '', $pm)) {
                $policy = strtolower($pm[1]);
            }
        }
        $out['email_dns']['dmarc'] = $policy; // none / quarantine / reject, or null when missing
    }

    // Page speed on a phone (Google PageSpeed Insights, free). Optional.
    $out['speed_score'] = null;
    if (cfg_opt('scan_pagespeed', true)) {
        try {
            $q = ['url' => $final, 'strategy' => 'mobile', 'category' => 'performance'];
            if ($k = (string) cfg_opt('pagespeed_api_key', '')) {
                $q['key'] = $k;
            }
            $ch = curl_init('https://www.googleapis.com/pagespeedonline/v5/runPagespeed?' . http_build_query($q));
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 70, CURLOPT_CONNECTTIMEOUT => 6]);
            $res = json_decode((string) curl_exec($ch), true);
            curl_close($ch);
            $score = $res['lighthouseResult']['categories']['performance']['score'] ?? null;
            $out['speed_score'] = $score === null ? null : (int) round($score * 100);
            $lcp = $res['lighthouseResult']['audits']['largest-contentful-paint']['numericValue'] ?? null;
            $out['speed_lcp_s'] = $lcp === null ? null : round($lcp / 1000, 1);
        } catch (Throwable $e) {
            $out['errors'][] = 'Page speed check failed.';
        }
    }
    return $out;
}

/** Turn a scan into Public findings suggestions: [check id => [result, note]]. */
function scan_suggestions(array $s, string $industry = ''): array
{
    if (empty($s['ok'])) {
        return [];
    }
    $sug = [];
    $formNote = ($s['forms'] ? $s['forms'] . ' contact form' . ($s['forms'] === 1 ? '' : 's') : 'No contact or quote form found')
        . '; phone ' . ($s['phone_shown'] ? ($s['click_to_call'] ? 'shown, tap to call' : 'shown, not tap-to-call') : 'not found')
        . ($s['chat'] ? '; chat: ' . implode(', ', $s['chat']) : '; no chat widget');
    $sug['pub_website_form'] = [$s['forms'] && $s['phone_shown'] ? ($s['click_to_call'] ? 'ok' : 'weak') : 'broken', $formNote];

    $mob = [];
    $mobLevel = 'ok';
    if (!$s['viewport']) { $mob[] = 'not built for phones (no mobile layout)'; $mobLevel = 'broken'; }
    if (($s['speed_score'] ?? null) !== null) {
        $mob[] = 'phone speed score ' . $s['speed_score'] . '/100' . (isset($s['speed_lcp_s']) && $s['speed_lcp_s'] !== null ? ', main content after ' . $s['speed_lcp_s'] . ' s' : '');
        if ($s['speed_score'] < 50) { $mobLevel = 'broken'; } elseif ($s['speed_score'] < 80 && $mobLevel === 'ok') { $mobLevel = 'weak'; }
    } else {
        $mob[] = 'home page loaded in ' . max(0.1, round($s['load_ms'] / 1000, 1)) . ' s (speed test not run)';
        if ($s['load_ms'] > 4000 && $mobLevel === 'ok') { $mobLevel = 'weak'; }
    }
    if (!$s['https']) { $mob[] = 'not secure (no https)'; $mobLevel = 'broken'; }
    $sug['pub_site_mobile'] = [$mobLevel, ucfirst(implode('; ', $mob))];

    $sug['pub_booking'] = $s['booking']
        ? ['ok', 'Online booking found: ' . implode(', ', $s['booking'])]
        : ['broken', 'No online booking found on the website'];

    $sug['pub_social'] = $s['socials']
        ? ['', 'Links found: ' . implode(', ', $s['socials']) . '. Check the last post date by hand.']
        : ['weak', 'No social media links on the website'];

    $c = [];
    $c[] = $s['privacy'] ? 'privacy policy found' : 'no privacy policy found';
    $c[] = $s['terms'] ? 'terms found' : 'no terms found';
    $sug['pub_compliance'] = [$s['privacy'] ? ($s['https'] ? 'ok' : 'weak') : 'broken', ucfirst(implode('; ', $c)) . '. Check industry licenses and disclosures by hand.'];

    $tech = (array) ($s['tech'] ?? []);
    $hasAnalytics = (bool) array_intersect($tech, SCAN_ANALYTICS);
    $sug['pub_tracking'] = [$hasAnalytics ? 'ok' : 'weak', ($tech ? 'Found: ' . implode(', ', $tech) : 'No tracking or marketing tools found')
        . ($hasAnalytics ? '' : '. Without analytics they can\'t tell which marketing brings leads.')];

    if (in_array($industry, ['lending', 'funding'], true)) {
        $sug['pub_license'] = $s['nmls']
            ? ['', 'NMLS number shown on the website. Check it is active in NMLS Consumer Access.']
            : ['weak', 'No NMLS number found on the website. Lenders must show it; check NMLS Consumer Access.'];
    } elseif ($s['license_no'] ?? false) {
        $sug['pub_license'] = ['', 'A license number is shown on the website. Check it is active with the state.'];
    }

    $e = $s['email_dns'] ?? [];
    if (($e['mx'] ?? null) !== null) {
        $parts = [($e['spf'] ? 'SPF set' : 'no SPF'), ($e['dmarc'] ? 'DMARC ' . $e['dmarc'] : 'no DMARC')];
        $level = ($e['spf'] && $e['dmarc'] && $e['dmarc'] !== 'none') ? 'ok' : (($e['spf'] || $e['dmarc']) ? 'weak' : 'broken');
        $sug['pub_email_dns'] = [$level, ucfirst(implode('; ', $parts)) . ($level !== 'ok' ? '. Follow-up emails may land in spam.' : '.')];
    }
    return $sug;
}

/** Apply a scan to the saved Public findings. Hand-entered results are kept; earlier scan results are refreshed. */
function apply_scan(int $licenseId, array $scan): int
{
    $data = profile_data($licenseId);
    $pub = (array) ($data['public'] ?? []);
    $n = 0;
    foreach (scan_suggestions($scan, (string) ($data['industry'] ?? '')) as $id => [$result, $note]) {
        $cur = $pub[$id] ?? null;
        $byHand = $cur && ($cur['result'] ?? '') !== '' && empty($cur['from_scan']);
        if ($byHand) {
            continue;
        }
        $pub[$id] = ['result' => $result, 'note' => 'Website scan: ' . $note, 'date' => now_iso(), 'from_scan' => true];
        $n++;
    }
    $hist = array_slice(array_merge((array) ($data['scans'] ?? []), [$scan]), -12);
    write_profile_data($licenseId, array_merge($data, ['public' => $pub, 'scans' => $hist]));
    return $n;
}

function last_scan(int $licenseId): ?array
{
    $s = profile_data($licenseId)['scans'] ?? [];
    return $s ? end($s) : null;
}
