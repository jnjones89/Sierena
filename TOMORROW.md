# Client tomorrow: fast path

You don't need Stripe, GoHighLevel or the Chrome Web Store to use this tomorrow.
You need the server on Hostinger (about 1 hour today). Everything else can follow.

## Today: get the server up (about 1 hour)
1. Build the files: `tools/build-release.sh https://sirenaflow.com/business`
2. hPanel → **Databases** → create a MySQL database and user.
3. hPanel → **File Manager** → `public_html` → upload `dist/business-<version>.zip` → **Extract**.
4. Copy `business/includes/config.sample.php` to `swa-config.php` **one level above** `public_html` and fill in only:
   - `db_dsn`, `db_user`, `db_pass`
   - `mail_from`, `owner_email`, `booking_url`
   - `admin_password` (long and random) and `data_key` (long and random; never change it later)
   - Optional: `anthropic_api_key`, so you can make the AI report in one click. Without it, use the copy-and-paste
     report prompt on the admin page with your own Claude or ChatGPT.
   - Leave Stripe values as they are for now. Leave the GHL tokens **empty**, so nothing is sent to GoHighLevel yet.
5. hPanel → PHP 8.1+, `max_execution_time` 300, SSL on.
6. Open `https://sirenaflow.com/business/admin.php` and sign in.

## Tonight or tomorrow before the meeting: the external audit (about 45 minutes)
1. **admin.php → New audit without payment**: company name, **your own email**, type **External audit**, plan by their team size.
   Leave "Email the key" unticked. Nothing goes to the prospect and nothing goes to GoHighLevel.
2. On their customer page, run the **Website scan** (type their website, about a minute). It fills in the website,
   booking, social, compliance and email-setup findings. **What's due** on the same page shows the rest.
   Under **Public findings**, add what the scan can't see, with numbers:
   - Website form and phone number; the site on a phone
   - Social media: last post, comments answered
   - **Test call** (answered? callback time?), **test DM**, **after-hours form**
   - Online booking
   - Google Business Profile: rating, review count, reviews in the last 90 days; replies to reviews
   - Compliance basics for their industry (privacy policy, licenses, disclosures)
   - Other notes: ads, offers, gaps
3. **Handoff tests** (same page): Test lead, Test booking and so on, if you've run them. Start these today, because
   reply times need hours to show.
4. **Open their portal ↗** → **Your business**: their industry, website and social links. Optionally fill the
   Client journey stations with what you observed.
5. **Report**: press **Get my instant AI report**, or copy the report prompt from admin into Claude. It writes an
   outside-in report: what a new customer experiences, what it likely costs them, and the fixes.
6. In the meeting, show their **Client journey** (red and amber stations with "Public check" notes) and the **Report**.

## When they sign: the internal audit
0. Give the owner the **employee notice** (their portal → Your team → Step 1, printable) to hand out before anyone installs.
1. On their customer page, change **Audit type** to **Client audit** and set the right seats.
   **Extend +30 days** if needed. Their public findings stay as the "before".
2. In the same form, change **Email** to theirs and tick **Email them the key**, then **Save**. They sign in to the
   portal with that email: the portal emails them a one-time sign-in link.
3. Install the extension on each team computer. Until the Chrome Web Store approves it, install it directly
   (about 2 minutes per computer):
   - Unzip `dist/workflow-shadow-audit-<version>.zip` into a folder on that computer.
   - Chrome → `chrome://extensions` → turn on **Developer mode** (top right) → **Load unpacked** → pick the folder.
   - Click the extension → **Have a team key?** → paste the key → turn tracking on.
4. A few days later everyone clicks **Send to my Business Portal**. Their report then has both views: outside-in and inside.
5. Optional: they connect their GoHighLevel from the Client journey page for real reply-speed, show-rate and close-rate numbers.
   Every later check shows Before → Now.

## Your own team (internal)
admin.php → **New audit without payment** → type **Internal**, your email, plan by team size, 365 days.
Install the extension the same way and run it on yourselves.

## What can wait until after tomorrow
Stripe (online payments), the GoHighLevel connection and workflows, and the Chrome Web Store listing. See `GO-LIVE.md`.
