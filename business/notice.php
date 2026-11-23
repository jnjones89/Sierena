<?php
/*
 * Notice to employees: a one-page, printable notice the client gives their team before anyone installs
 * the extension. Filled in with the company's name. For signed-in customers (or admin via "Open their portal").
 */
declare(strict_types=1);
require __DIR__ . '/includes/lib.php';

start_session();
$license = isset($_SESSION['license_id']) ? find_license_by_id((int) $_SESSION['license_id']) : null;
if (!$license) {
    redirect(site_url('portal.php'));
}
$profile = load_profile((int) $license['id']);
$company = $profile['company'] ?: ($license['company'] ?: 'Your employer');
$brand   = (string) cfg('brand_name');
$contact = (string) cfg('owner_email');

render_header('Notice to employees');
?>
  <div class="no-print">
    <p><a href="portal.php?page=team">← Your team</a></p>
    <div class="note"><b>For the business owner.</b> Give this notice to each person before they install the extension, and keep a signed copy.
      Some states (including New York, Connecticut and Delaware) require written notice of electronic monitoring. This template is general
      information, not legal advice: have your attorney review it for your state and your workplace.</div>
    <p><button class="btn primary" type="button" onclick="window.print()">Print or save as PDF</button></p>
  </div>

  <article class="card notice-doc">
    <h1>Notice of workflow audit</h1>
    <p><b><?= h($company) ?></b> is running a short <b>workflow audit</b> with <?= h($brand) ?>, using the Workflow Shadow Audit
      extension for Google Chrome. The goal is to find repetitive work that can be simplified or automated. It is not used to judge
      individual performance.</p>

    <h2>What it records</h2>
    <ul>
      <li>The names of the websites you use in Chrome (for example <i>mail.google.com</i>), never full web addresses or page content.</li>
      <li>How long each website is in use, and when you switch from one website to another.</li>
      <li>Whether the computer is idle, so idle time is not counted.</li>
      <li>The role you choose (for example "Sales").</li>
      <li>Your answers to 3 optional questions when you send your audit (the task you repeat most, how long it takes, what slows you down), only if you fill them in.</li>
    </ul>

    <h2>What it never records</h2>
    <ul>
      <li>What you type, read or click on websites, including emails, messages, documents and forms.</li>
      <li>Passwords, screenshots, keystrokes, files on your computer, or anything outside Chrome.</li>
      <li>Anything in incognito windows.</li>
    </ul>

    <h2>Who sees it</h2>
    <p><?= h($company) ?> and <?= h($brand) ?> see the results combined, by role: which tools the team uses, time spent and repeated tasks.
      The extension is read-only: it does not change anything on your computer.</p>

    <h2>When it runs</h2>
    <p>You will always know when it is on: the extension icon shows <b>ON</b>, it says "You're being shadowed" when you open it,
      and Chrome shows you a notice each day it runs. Only while tracking is turned on, on work computers, during the audit period<?= license_monitoring($license) ? ' and the monthly check-ins that follow' : '' ?>.
      You can pause it any time with the switch in the extension. You can see what it recorded with <b>Download my data</b>.</p>

    <h2>Questions</h2>
    <p>Ask your manager, or contact <?= h($brand) ?> at <?= h($contact) ?>.</p>

    <h2>Acknowledgment</h2>
    <p>I have read this notice and understand that the workflow audit described above will be used on the work computer I use.</p>
    <p class="sign">Name: ______________________________ &nbsp; Signature: ______________________________ &nbsp; Date: ____________</p>
  </article>
<?php
render_footer();
