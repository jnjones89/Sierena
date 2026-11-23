# What the Workflow Shadow Audit checks, and when

Nothing runs on its own. Each check runs when it's due, and admin.php shows what's due for every client
(**Due now** on the home page, **What's due** on each customer page), with a button or a how-to for each step.

## 1. Outside view (day 0–1, every client and prospect)
| Check | How | What it finds |
|---|---|---|
| **Website scan** | Button in admin (about a minute) | Contact or quote form, phone number (tap to call or not), online booking (Calendly, Acuity, GoHighLevel, Square, Vagaro, Zocdoc, Jobber and others), chat widget, phone-friendly layout, phone speed score (Google), https, privacy policy and terms, social media links, email setup (SPF / DMARC, so follow-ups don't land in spam), tools on the site (analytics, Meta / Google / TikTok pixels, GoHighLevel, HubSpot, Mailchimp, WordPress…), NMLS or license number shown |
| **Ads** | Your team looks them up | Meta Ad Library and Google Ads Transparency Center: are they running ads, and where do the ads send people? |
| **Job postings** | Your team looks | Indeed, LinkedIn, their careers page: hiring for admin or follow-up roles means manual work |
| **Reputation and complaints** | Your team looks | BBB, Yelp, Facebook reviews; CFPB complaints for lenders, funders and credit repair |
| **License lookup** | Your team looks | NMLS Consumer Access, state insurance department / NIPR, state boards |
| **Test call** | Your team calls | Answered live? Voicemail? How long until a call back? |
| **Test DM / chat** | Your team messages them | Reply time on Facebook, Instagram or website chat |
| **After-hours form** | Your team fills in their form at night | Is there an instant reply? |
| **Google reviews** | Your team looks them up | Rating, number of reviews, reviews in the last 90 days, owner replies |
| **Social activity** | Your team looks | Last post date, comments answered |
| **Compliance basics** | Your team looks | Licenses and disclosures their industry needs on the site |
| **Handoff tests** | Your team runs them | Test lead (reply time), follow-up count, test booking (confirmation and reminders), no-show (rebooked?), recap after a call |

Calls and texts stay manual on purpose: software that calls or texts businesses automatically can run into telemarketing rules.

## 2. Inside view (day 2–10, once they're a client)
| Check | How | What it finds |
|---|---|---|
| **Browser audit** | Extension on each team computer, runs while they work | Tools used and time in each, repeated 4-step tasks, back-and-forth between tools, quick check-ins (social, chat, email), idle time excluded. Website names only: never content, typing, emails or files. |
| **Client journey (7 stations)** | Owner answers, or you fill it in with them | Lead capture, speed to lead, follow-up, booking, onboarding, delivery, retention and referral: process, owner and automation at each, plus every step from lead to referral |
| **Back-Office Check** | Owner answers quick questions | Processes and SOPs, follow-up, contracts, compliance and data security, with extra questions for their industry |
| **Software they pay for** | Owner lists it | Monthly cost, and which tools the team actually used |
| **CRM check (GoHighLevel)** | Owner connects read-only | Last 90 days: lead sources, reply speed, leads never answered, after-hours leads, missed calls and call-backs, follow-ups per lead, show rate, no-show rebooking, close rate, stuck deals, contact data quality (missing phone or email, duplicates). Healthcare: only after a BAA is signed. |
| **What the team said** | 3 optional questions in the extension when they send | The task each person repeats most, how long it takes a day, what slows them down (catches phone, desktop apps and paperwork) |
| **Team by role** | Owner fills in (Your business) | Roles, people per role and hourly cost, so the cost math is real |
| **Targets** | You agree them at kickoff (admin) | E.g. reply within 5 minutes 80%, show rate 80%; shown as met / not yet against their CRM numbers |

## 3. Results
- **Report**: written by AI from everything above (or copy the prompt into Claude), then your team's **final plan**.
- An outside-in report works for a prospect from the outside view alone.

## 4. Every month after (while they're subscribed or you keep their key active)
- Team sends a fresh browser audit → month-by-month progress.
- **CRM check again** → Before → Now (reply speed, show rate, close rate…).
- **Website scan again** → see whether booking, speed and email setup got fixed.

## Before a client's team installs anything
Give each person the **employee notice** (portal → Your team → Step 1, printable). Some states require written
notice of electronic monitoring; have your attorney review the template once.

## Agreements
`CLIENT-AGREEMENT-CLAUSES.md`: scope, test inquiries, employee notice, healthcare / BAA, data use, fees. Draft for your attorney.

## Ideas for later
- Google reviews pulled automatically (needs a paid Google Places key)
- Competitor comparison (same scan on 2–3 competitors, side by side)
- Missed-call text-back test (a real person calls after hours and waits for an automatic text)
- Invoicing and collections (read-only QuickBooks: overdue invoices, days to get paid)
