<?php
/**
 * When each check should run, per customer. Nothing runs by itself: this tells your team what is due,
 * and admin has a button for each step. Day numbers count from when the key was created.
 */

/** @return list<array{task:string,how:string,when:int,done:bool,due:bool,repeat:bool}> */
function audit_schedule(array $license): array
{
    $lid     = (int) $license['id'];
    $type    = audit_type($lid);
    $start   = strtotime((string) $license['created_at']) ?: time();
    $day     = fn(int $n) => $start + $n * 86400;
    $data    = profile_data($lid);
    $pub     = (array) ($data['public'] ?? []);
    $tests   = (array) ($data['tests'] ?? []);
    $scan    = last_scan($lid);
    $audits  = list_audits($lid);
    $lastAudit = $audits ? max(array_map(fn($a) => strtotime((string) $a['created_at']), $audits)) : null;
    $devices = count(list_devices($lid));
    $stDone  = count(array_filter(load_stations($lid), fn($a) => ($a['process'] ?? '') !== '' && ($a['owner'] ?? '') !== '' && ($a['automation'] ?? '') !== ''));
    $hasReport = (bool) latest_report($lid, 'ai') || (bool) latest_report($lid, 'final');
    $hasFinal  = (bool) latest_report($lid, 'final');
    $crm     = crm_load($lid);
    $checked = fn(string $id) => ($pub[$id]['result'] ?? '') !== '';

    $t = [];
    $add = function (string $task, string $how, int $when, bool $done, bool $repeat = false) use (&$t) {
        $t[] = ['task' => $task, 'how' => $how, 'when' => $when, 'done' => $done, 'repeat' => $repeat];
    };

    // Outside view: every audit starts here.
    $add('Website scan', 'Customer page → Website scan → Run', $day(0), (bool) $scan);
    $add('Test call, DM and after-hours form', 'Do them by hand, then record them under Public findings',
        $day(0), $checked('pub_test_call') && $checked('pub_test_dm') && $checked('pub_after_hours'));
    $add('Handoff tests (test lead, booking)', 'Run them, then record under Handoff tests', $day(1),
        (bool) array_filter($tests, fn($x) => ($x['result'] ?? '') !== ''));
    $add('Google reviews and social check', 'Rating, review count, replies, last post; record under Public findings',
        $day(1), $checked('pub_gbp') && $checked('pub_review_reply'));
    $add('Ads, job postings, reputation, license', 'Meta Ad Library, Google Ads Transparency, Indeed or LinkedIn, BBB and complaints, license lookup',
        $day(1), $checked('pub_ads') && $checked('pub_jobs') && $checked('pub_reputation') && $checked('pub_license'));

    if ($type === 'external') {
        $add('Outside-in report', 'Open their portal → Report, or copy the report prompt', $day(2), $hasReport);
    } else {
        $add('Team connected', 'Send the key; each person installs the extension and pastes it', $day(2), $devices > 0);
        $add('Team audits sent in', 'After a few days of normal work, everyone clicks Send to my Business Portal', $day(7), (bool) $audits);
        $add('Client journey answered (7 stations)', 'Owner fills it in, or you fill it in with them on a call', $day(7), $stDone >= 7);
        $add('Report and final plan', 'Generate the report, then publish the final plan below', $day(10), $type === 'internal' ? $hasReport : $hasFinal);

        // Every month after: run the same checks again to see Before → Now.
        if (license_is_active($license)) {
            if ($lastAudit) {
                $add('Monthly re-audit', 'Team sends in a fresh audit (same extension, same key)', $lastAudit + 30 * 86400, false, true);
            }
            if (!empty($crm['stats'])) {
                $lastCrm = crm_ts($crm['stats']['checked_at']) ?: $start;
                $add('CRM check again', 'Their portal → Client journey → CRM numbers → Check again', $lastCrm + 30 * 86400, false, true);
            }
            if ($scan) {
                $add('Website scan again', 'Customer page → Website scan → Run', (strtotime((string) $scan['scanned_at']) ?: $start) + 30 * 86400, false, true);
            }
        }
    }
    $soon = time() + 86400;
    foreach ($t as &$x) {
        $x['due'] = !$x['done'] && $x['when'] <= $soon;
    }
    unset($x);
    usort($t, fn($a, $b) => [$a['done'], $a['when']] <=> [$b['done'], $b['when']]);
    return $t;
}

/** Everything due across all active customers, for the admin home page. */
function due_across_customers(int $limit = 40): array
{
    $rows = [];
    foreach (db()->query("SELECT * FROM licenses WHERE status = 'active' ORDER BY id DESC LIMIT 300")->fetchAll() as $lic) {
        if (!license_is_active($lic)) {
            continue;
        }
        foreach (audit_schedule($lic) as $task) {
            if ($task['due']) {
                $rows[] = $task + ['license' => $lic];
            }
        }
    }
    usort($rows, fn($a, $b) => $a['when'] <=> $b['when']);
    return array_slice($rows, 0, $limit);
}
