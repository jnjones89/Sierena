<?php
declare(strict_types=1);
require __DIR__ . '/includes/lib.php';

$canceled = isset($_GET['canceled']);
$error    = (string) ($_GET['error'] ?? '');
$prefill  = filter_var((string) ($_GET['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
$selected = (string) ($_GET['plan'] ?? (isset($_GET['solo']) ? 'solo' : 'team'));
$plans    = (array) cfg('plans');
if (!isset($plans[$selected])) {
    $selected = (string) array_key_first($plans);
}
$industry   = (string) ($_GET['industry'] ?? '');
$extUrl     = (string) cfg_opt('extension_url', '');

render_header('Team Audit');
?>
<h1>Find what's slowing your business down</h1>
<p class="lead">Run the private, read-only audit for a few days, on your own or with your whole team. You get one report:
your biggest bottlenecks, the repetitive tasks behind them, the AI agents you need, and a step-by-step plan to fix them.</p>
<div class="trust">
  <span><b>Read-only.</b> Nothing on your computers is changed.</span>
  <span><b>Never sees</b> emails, files, passwords or typing.</span>
  <span><b>Remove it any time</b> in one click.</span>
</div>

<div class="free-cta">
  <span><b>Not ready to pay?</b> Start with the free audit: one person, 5 hours, no card.</span>
  <a class="btn small" href="#free">Try it free ↓</a>
</div>

<?php if ($canceled): ?>
  <div class="alert error">Checkout was canceled. No charge was made.</div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= h($error) ?></div>
<?php endif; ?>

<?php if (!stripe_ready()): ?>
<section class="card">
  <h2>Talk to us to get started</h2>
  <p class="muted">We set up Solo and Team Audits for you directly. Book a short call and we'll get your team going.</p>
  <a class="btn primary" href="<?= h((string) cfg('booking_url')) ?>" target="_blank" rel="noopener">Book a call</a>
</section>
<?php endif; ?>
<form method="post" action="checkout.php"<?= stripe_ready() ? '' : ' hidden' ?>>
  <div class="grid">
    <?php foreach ($plans as $key => $plan): ?>
      <label class="card plan selectable<?= $key === $selected ? ' featured' : '' ?>">
        <input type="radio" name="plan" value="<?= h($key) ?>" <?= $key === $selected ? 'checked' : '' ?>>
        <h2><?= h($plan['name']) ?> <span class="price"><?= h($plan['price_label']) ?></span></h2>
        <?php if (!empty($plan['solo'])): ?>
          <p class="muted small">Monthly · cancel any time · just you</p>
          <ul>
            <li>No 5-hour limit: audit your whole week</li>
            <li>Back-Office Check for your industry</li>
            <li>Your tools and what they really cost</li>
            <li><?= h(report_bullet($plan)) ?></li>
            <li>Your free audit hours carry over</li>
            <li>Month-by-month progress, Before → Now</li>
          </ul>
        <?php else: ?>
          <p class="muted small">Monthly · cancel any time · up to <?= (int) $plan['people'] ?> people</p>
          <ul>
            <li>Browser audit for up to <?= (int) $plan['people'] ?> people</li>
            <li>Back-Office Check for your industry</li>
            <li><?= h(report_bullet($plan)) ?></li>
            <li>Month-by-month progress, Before → Now</li>
          </ul>
        <?php endif; ?>
      </label>
    <?php endforeach; ?>
  </div>

  <section class="card" style="max-width:560px">
    <h2>Your details</h2>
    <label>Work email
      <input type="email" name="email" required maxlength="255" value="<?= h($prefill) ?>" placeholder="you@company.com">
    </label>
    <label>Company name
      <input type="text" name="company" required maxlength="200" placeholder="Acme Inc.">
    </label>
    <label class="agree"><input type="checkbox" name="agree_terms" value="1" required>
      <span>I understand that <b>all payments are final</b>. I can cancel any time to stop future charges.</span></label>
    <button class="btn primary block" type="submit">Continue to secure checkout →</button>
    <p class="muted small"><?= h(billing_terms_text()) ?></p>
    <p class="muted small">You'll pay on Stripe. Your team key appears right after payment and is emailed to you.
      Cancel any time from your Business Portal. If we build your agents, your first month is credited toward the build.</p>
  </section>
</form>

<section class="card">
  <h2>What every Team Audit includes</h2>
  <ul class="steps">
    <li><b>Browser audit</b> — each person runs the private, read-only extension for a few days.</li>
    <li><b>Back-Office Check</b> — your processes and SOPs, follow-up, contracts, compliance and data security, set up the way <?= h((string) cfg('brand_name')) ?> would set up your back office.</li>
    <li><b><?= ai_reports_enabled() ? 'Instant AI report' : 'Your report' ?></b> — your bottlenecks, the AI agents you need, a step-by-step fix and what it is costing you.</li>
    <li><b>Final plan from our team</b> — reviewed by a person, with the SOPs to write first. If we build your agents, your first month is credited toward the build.</li>
    <li><b>Every month after</b> — keep auditing and see what improved: hours, repeated tasks and, if you connect GoHighLevel, your real numbers Before → Now.</li>
  </ul>
  <h3>Every industry is checked differently</h3>
  <div class="grid industry-grid">
    <?php foreach (industry_highlights() as $key => $checks): ?>
      <div class="card<?= $key === $industry ? ' featured' : '' ?>" style="margin:0">
        <b><?= h(industry_label($key)) ?></b>
        <ul class="small"><?php foreach ($checks as $c): ?><li><?= h($c) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="disclaimer">Compliance checks are general guidance for your industry, not legal advice.</p>
</section>

<section class="card">
  <h2>Stay as long as it helps</h2>
  <p class="muted">Your plan is monthly. The first month finds the problems and gives you the plan. After that, keep auditing every month
    and see what improved: hours tracked, repeated tasks, tab-jumping and, if you connect GoHighLevel, your reply speed, show rate
    and close rate, Before → Now. Cancel any time from your Business Portal.</p>
</section>

<section class="card" id="free">
  <h2>Free audit</h2>
  <p class="muted">Add the free Workflow Shadow Audit extension to Chrome and work like normal. After 5 hours of work it shows the task
    you repeat most, the AI agent that can do it for you, and a simple step-by-step fix. No card, no account. Private and read-only.</p>
  <?php if ($extUrl !== ''): ?>
    <a class="btn primary" href="<?= h($extUrl) ?>" target="_blank" rel="noopener">Add to Chrome, free</a>
  <?php else: ?>
    <p class="muted small"><b>Coming soon to the Chrome Web Store.</b> Want early access? <a href="<?= h((string) cfg('booking_url')) ?>" target="_blank" rel="noopener">Contact us</a>.</p>
  <?php endif; ?>
</section>

<p class="muted small">Already a customer? <a href="portal.php">Sign in to your Business Portal</a>.</p>
<script>
document.querySelectorAll('.selectable input[type=radio]').forEach(function (r) {
  r.addEventListener('change', function () {
    document.querySelectorAll('.selectable').forEach(function (c) { c.classList.remove('featured'); });
    r.closest('.selectable').classList.add('featured');
  });
});
</script>
<?php render_footer();
