# Chrome Web Store compliance checklist: Workflow Shadow Audit

Checked against the Chrome Web Store program policies as of this build. **Before you submit, open each policy link
below and confirm nothing has changed** (Google updates these pages; I couldn't load the live pages from the build environment).

Policies: https://developer.chrome.com/docs/webstore/program-policies/policies
User data and Limited Use: https://developer.chrome.com/docs/webstore/program-policies/limited-use
Disclosure and consent: https://developer.chrome.com/docs/webstore/program-policies/disclosure-requirements
Permissions: https://developer.chrome.com/docs/webstore/program-policies/permissions
Privacy policy: https://developer.chrome.com/docs/webstore/program-policies/privacy

| Rule | What the policy asks | How we comply |
|---|---|---|
| **Single purpose** | One clear purpose | Shows how working time is spread across websites to find repeated tasks to automate. Every feature serves that. |
| **Prominent disclosure and consent** | Browsing activity is personal and sensitive data. Tell users in the extension what is collected and how it's used and shared, and get an affirmative action (not just a privacy-policy link) before collecting | Start screen lists what is recorded and what isn't; **"I understand and agree" checkbox required** before the audit starts. Team key: separate **"I agree to share my audit with my company"** checkbox, before anything goes to the company. Email step says exactly what is sent. |
| **Limited Use** | Use data only for the single purpose; no selling; no use or transfer for advertising; humans read it only with consent, for security, legal reasons, or aggregated | No selling, no ads. Free-audit follow-up emails only with the optional **"Also email me tips"** checkbox (unticked by default); without it, the lead is never sent to GoHighLevel. Admin marks who agreed. Team review is part of the paid service the company asked for, and the privacy policy says when people on our team look. |
| **Privacy policy** | Linked in the dashboard and accurate: what's collected, how it's used, who it's shared with | `business/privacy.php`, linked from the extension (consent boxes), every page footer and the listing. Covers the extension, portal, CRM check, consent, sharing (Stripe, Anthropic, GoHighLevel, ALJA), retention and deletion. Must be live before you submit. |
| **Secure handling** | HTTPS for personal data | All requests go to `https://sirenaflow.com/business`. Keep SSL on in Hostinger. |
| **Minimum permissions** | Only what the feature needs | `tabs` (active tab's domain), `idle` (don't count idle time), `storage` (local audit), `notifications` (daily "audit is on" notice). No host permissions, no content scripts, no `<all_urls>`, no `history`, no `scripting`. Justifications are in `STORE-LISTING.md`. |
| **Private windows** | Respect incognito | `"incognito": "not_allowed"` in the manifest, and incognito tabs are ignored in code. |
| **Not covert / no spyware behavior** | Monitoring software must be transparent | ON badge, "You're being shadowed for [Company]'s workflow audit" banner and hover text, a notice when it starts and once a day, pin reminder, pause switch, Download my data, removable any time. |
| **No remote code** | MV3, all code in the package | No remote scripts; everything is in the zip. |
| **Accurate listing** | Description and screenshots match what the extension does | Description describes only real features. Screenshot 4 shows the companion Business Portal (a website), clearly labeled "paid audits". |
| **Working functionality** | Buttons and links must work | When Stripe isn't set up, the pricing page shows "Talk to us" instead of a checkout that would fail. |
| **Notifications** | No spam | At most one notice a day, only while the audit is on. |
| **Data disclosure form** | Tick what you collect | Personally identifiable information (work email); Web history (domain names and time). Not collected: content, keystrokes, location, health, finance, authentication. Optional typed answers are the user's own text, sent only when they click Send. |
| **Developer info** | Verified contact and trader details | Business account, business address and email (see the setup notes). |

## Still on you before submitting
1. Server live on Hostinger, so the privacy policy link opens.
2. Read the five policy pages above once and confirm nothing new applies.
3. In the dashboard's Privacy tab, tick exactly the boxes listed above and paste the justifications from `STORE-LISTING.md`.
4. Have your attorney glance at `business/privacy.php`, the employee notice and `CLIENT-AGREEMENT-CLAUSES.md`.
