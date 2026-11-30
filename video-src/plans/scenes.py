"""Builds one HTML page per scene for the three SirenaFlow plan videos."""
import json, os
LENS = json.load(open('/home/claude/build/vo/lens.json'))
LEAD, TAIL = 0.55, 0.9   # silence before VO, hold after VO
OUT = '/home/claude/build/html'; os.makedirs(OUT, exist_ok=True)

CSS = """
*{box-sizing:border-box}html,body{margin:0}
body{width:1280px;height:720px;overflow:hidden;font-family:Jost,sans-serif;color:#1b1f4b;
 background:radial-gradient(520px 420px at 1010px 150px,rgba(196,190,247,.38),transparent 70%),
 radial-gradient(460px 380px at 90px 690px,rgba(250,205,222,.28),transparent 70%),
 radial-gradient(500px 400px at 1180px 720px,rgba(214,206,250,.22),transparent 70%),#fcfbff}
.logo{position:absolute;left:60px;top:48px;font:400 21px 'Playfair Display';color:#1b1f4b}
.logo i,.big i{color:#5b5fc7}
.ex{position:absolute;right:60px;top:56px;font:500 10px Jost;letter-spacing:.22em;color:#b6b6c8}
.stage{position:absolute;inset:0;animation:out .45s ease-in both;animation-delay:var(--out)}
@keyframes out{to{opacity:0}}
.a{animation:up .75s cubic-bezier(.2,.7,.2,1) both;animation-delay:var(--d,0s)}
@keyframes up{from{opacity:0;translate:0 16px}}
.p{animation:pop .55s cubic-bezier(.3,1.4,.5,1) both;animation-delay:var(--d,0s)}
@keyframes pop{from{opacity:0;scale:.86}}
.L{position:absolute;left:96px;top:50%;translate:0 -50%;width:540px}
.C{position:absolute;left:0;right:0;top:50%;translate:0 -50%;text-align:center}
.k{font:500 12px Jost;letter-spacing:.22em;color:#5b5fc7;text-transform:uppercase;display:flex;align-items:center;gap:12px}
.C .k{justify-content:center}
.k:before{content:"";width:28px;height:1px;background:#5b5fc7}
h1{font:400 46px/1.14 'Playfair Display';margin:16px 0 0;letter-spacing:-.005em}
.C h1{font-size:58px}
h1 em{color:#5b5fc7}
.sub{font:400 18px/1.5 Jost;color:#6b6b80;margin-top:18px}
.card{position:absolute;background:#fff;border-radius:16px;box-shadow:0 30px 60px -28px rgba(27,31,75,.38),0 2px 8px rgba(27,31,75,.06);padding:18px 20px;font-size:15px}
.cap{font:500 10.5px Jost;letter-spacing:.18em;text-transform:uppercase;color:#8c8ca3}
.ttl{font:400 20px 'Playfair Display';margin-top:4px}
.ok{display:inline-block;background:#e3f5ea;color:#1f7a4a;font-size:12.5px;font-weight:500;border-radius:999px;padding:3px 10px;margin-top:8px}
.bad{display:inline-block;background:#fde8ea;color:#b4323f;font-size:12.5px;font-weight:500;border-radius:999px;padding:3px 10px}
.row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f0f6}
.row:last-child{border-bottom:0}
.dot{width:26px;height:26px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600}
.dr{background:#fde8ea;color:#c23847}.dg{background:#e3f5ea;color:#1f7a4a}.di{background:#ecebfb;color:#5b5fc7}
.row b{font-weight:500}.row small{display:block;color:#8c8ca3;font-size:12.5px}
.chip{position:absolute;background:#fff;border-radius:999px;padding:10px 16px;font-size:14px;font-weight:500;box-shadow:0 18px 36px -16px rgba(27,31,75,.4);white-space:nowrap}
.chip.g{color:#1f7a4a}
.proof{position:absolute;background:#1b1f4b;color:#fff;border-radius:14px;padding:12px 18px;font-size:14px;box-shadow:0 20px 40px -18px rgba(27,31,75,.6)}
.proof small{display:block;font:500 10px Jost;letter-spacing:.18em;text-transform:uppercase;color:#b9bbf0;margin-bottom:3px}
.proof b{font:400 21px 'Playfair Display'}
.phone{position:absolute;width:300px;height:560px;border-radius:44px;background:#1d1d22;padding:12px;box-shadow:0 40px 70px -30px rgba(27,31,75,.55)}
.scr{width:100%;height:100%;border-radius:34px;background:#fff;overflow:hidden;font-family:-apple-system,'Inter',sans-serif}
.isl{width:96px;height:26px;border-radius:14px;background:#1d1d22;margin:10px auto 0}
.ih{text-align:center;padding:10px 0 10px;border-bottom:1px solid #eee}
.av{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#b9a4e8,#8b7fd6);color:#fff;display:flex;align-items:center;justify-content:center;margin:0 auto 4px;font-weight:600}
.ih b{font-size:13px}.ih small{display:block;font-size:10.5px;color:#8a8a95}
.msgs{padding:12px 12px;display:flex;flex-direction:column;gap:8px;font-size:13px;line-height:1.35}
.miss{color:#ff3b30;font-size:11.5px;text-align:center}
.me{align-self:flex-end;background:#0a84ff;color:#fff;border-radius:17px 17px 4px 17px;padding:8px 11px;max-width:84%}
.th{align-self:flex-start;background:#e9e9eb;border-radius:17px 17px 17px 4px;padding:8px 11px;max-width:84%}
.big{font:400 72px 'Playfair Display'}
.line{display:flex;align-items:center;justify-content:center;gap:14px;font:500 12px Jost;letter-spacing:.24em;color:#5b5fc7;margin-top:8px}
.line:before,.line:after{content:"";width:40px;height:1px;background:#c9c7ef}
.pills{display:flex;gap:10px;justify-content:center;margin-top:26px;flex-wrap:wrap}
.pill{border:1px solid #e3e1f3;background:#fff;border-radius:999px;padding:8px 16px;font-size:14px;color:#4a4a63}
.btn{display:inline-block;margin-top:28px;background:#1b1f4b;color:#fff;border-radius:999px;padding:15px 30px;font-size:17px}
.url{font:500 12px Jost;letter-spacing:.24em;color:#5b5fc7;margin-top:18px}
.kp{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:12px}
.kp div{background:#f7f6fd;border-radius:10px;padding:10px 12px}.kp b{font:400 26px 'Playfair Display';display:block}.kp small{color:#8c8ca3;font-size:12px}
.bar{height:8px;border-radius:4px;background:#eeedf7;margin-top:10px;overflow:hidden}.bar i{display:block;height:100%;background:#5b5fc7;border-radius:4px}
.tbl .row{justify-content:space-between}.tbl .row span{color:#8c8ca3;font-size:13.5px}
.todo{position:absolute;background:#fff;border-radius:12px;padding:12px 16px;font-size:15px;box-shadow:0 18px 36px -18px rgba(27,31,75,.4);display:flex;gap:10px;align-items:center}
.todo i{width:16px;height:16px;border:2px solid #c9c7ef;border-radius:5px;flex:none}
.tile{position:absolute;width:210px;background:#fff;border-radius:16px;padding:18px;box-shadow:0 26px 50px -26px rgba(27,31,75,.38)}
.tile b{display:block;font:400 19px/1.25 'Playfair Display';margin:10px 0 2px}
.ico{width:38px;height:38px;border-radius:11px;background:#ecebfb;color:#5b5fc7;display:flex;align-items:center;justify-content:center;font-size:18px}
.step{position:absolute;width:190px;background:#fff;border-radius:14px;padding:14px 16px;box-shadow:0 20px 40px -22px rgba(27,31,75,.4);font-size:14.5px}
.step small{display:block;color:#8c8ca3;font-size:12px;margin-top:2px}
.arrow{position:absolute;color:#b9b6ec;font-size:22px}
.cal{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-top:10px;font-size:12.5px;text-align:center;color:#6b6b80}
.cal span{padding:6px 0;border-radius:8px}.cal .on{background:#5b5fc7;color:#fff}.cal .h{color:#b6b6c8;font-size:10.5px}
"""

def page(name, dur, inner, center=False, example=True):
    html = f"""<!doctype html><html><head><meta charset="utf-8"><style>{CSS}</style></head>
<body><div class="logo">Sirena<i>Flow</i></div>{'<div class="ex">EXAMPLE</div>' if example and not center else ''}
<div class="stage" style="--out:{dur-0.45:.2f}s">{inner}</div><script>document.querySelectorAll('[data-d]').forEach(e=>e.style.setProperty('--d',e.dataset.d+'s'))</script></body></html>"""
    open(f'{OUT}/{name}.html', 'w').write(html)
    return name, dur

def d(t):  # delay attr (t in seconds after VO start)
    return f'data-d="{LEAD+t:.2f}"'

def left(k, h, sub=''):
    return f'<div class="L"><div class="k a" {d(-0.4)}>{k}</div><h1 class="a" {d(-0.25)}>{h}</h1>' + \
           (f'<div class="sub a" {d(0.4)}>{sub}</div>' if sub else '') + '</div>'

def center(k, h, extra=''):
    return f'<div class="C"><div class="k a" {d(-0.4)}>{k}</div><h1 class="a" {d(-0.25)}>{h}</h1>{extra}</div>'

def end(plan, pills, tag=''):
    ps = ''.join(f'<span class="pill">{p}</span>' for p in pills)
    return f"""<div class="C"><div class="big a" {d(-0.4)}>Sirena<i>Flow</i></div><div class="line a" {d(-0.2)}>{plan}</div>
{f'<div class="sub a" {d(0.2)} style="font-size:20px">{tag}</div>' if tag else ''}
<div class="pills a" {d(0.6)}>{ps}</div><div class="btn p" {d(2.2)}>Book a free growth audit</div><div class="url a" {d(2.6)}>SIRENAFLOW.COM</div></div>"""

def phone(x, y, msgs, head=('JR', 'Jasmine R.', 'Text Message · Today 9:42 PM')):
    m = ''.join(f'<div class="{c} a" {d(t)}>{txt}</div>' for c, txt, t in msgs)
    return f"""<div class="phone a" {d(-0.1)} style="left:{x}px;top:{y}px"><div class="scr"><div class="isl"></div>
<div class="ih"><div class="av">{head[0]}</div><b>{head[1]}</b><small>{head[2]}</small></div><div class="msgs">{m}</div></div></div>"""

def checklist(groups, x, y, w, t0, step=0.45):
    out, t = '', t0
    for cap, items in groups:
        out += f'<div class="cap" style="margin-top:{0 if not out else 12}px">{cap}</div>'
        for it in items:
            out += f'<div class="row a" {d(t)}><div class="dot dg">✓</div><b>{it}</b></div>'; t += step
    return f'<div class="card a" {d(t0-0.3)} style="left:{x}px;top:{y}px;width:{w}px">{out}</div>'

def dur(key): return LEAD + LENS[key] + TAIL

LEAKS = [('Missed', 'Calls and DMs nobody answers'), ('Slow', 'They booked somewhere else'),
         ('No-show', 'An empty chair'), ('Forgotten', 'Past patients never called back')]

def core():
    S = []
    S.append(page('core_open', dur('core_open'), center('Core plan', 'You’re with a patient.<br><em>Someone else is trying to book.</em>') +
        f'<div class="chip p" {d(2.0)} style="left:820px;top:150px">💬 Instagram DM · 9:42 PM</div>', center=True))
    rows = ''.join(f'<div class="row a" {d(t)}><div class="dot dr">!</div><div><b>{a}</b><small>{b}</small></div></div>'
                   for (a, b), t in zip(LEAKS, [4.3, 5.3, 6.4, 7.2]))
    S.append(page('core_leak', dur('core_leak'), left('The real problem', 'Not a lead problem.<br><em>A leak problem.</em>') +
        f'<div class="card a" {d(3.6)} style="left:720px;top:170px;width:400px"><div class="cap">Where patients leak out</div>{rows}</div>'))
    pills = ''.join(f'<span class="ok p" {d(1.0+i*0.35)} style="font-size:15px;padding:8px 16px;margin:0 5px">✓ {a} sealed</span>' for i, (a, _) in enumerate(LEAKS))
    S.append(page('core_seal', dur('core_seal'), center('Core plan', 'Core seals all four.<br><em>And we run it for you.</em>', f'<div style="margin-top:30px">{pills}</div>'), center=True))
    S.append(page('core_reply', dur('core_reply'), left('Leads → confirmed bookings', 'Answered in<br><em>60 seconds.</em>', 'Every call, DM, chat and form, day or night, in your practice’s voice. Then we follow up until they book.') +
        phone(760, 80, [('miss', '✆ Missed call · 9:42 PM', 0.6), ('me', 'Hi Jasmine! Sorry we missed you at Juniper Glow. Want to book a consult this week? Reply STOP to opt out.', 1.6),
                        ('th', 'Yes! Thursday after 3?', 3.6), ('me', 'Thursday at 3:30 works. You’re all set ✨', 5.0)]) +
        f'<div class="chip g p" {d(6.2)} style="left:1000px;top:560px">✓ Booked · Thu 3:30 PM</div>' +
        f'<div class="proof a" {d(7.0)} style="left:96px;top:560px"><small>Client result</small><b>40 after-hours leads</b><br>answered in month one</div>'))
    S.append(page('core_keep', dur('core_keep'), left('Book & keep', 'Every appointment,<br><em>held.</em>', 'Confirmations, reminders and a booking deposit. Missed visits rebooked. Past patients brought back.') +
        f'<div class="card a" {d(0.3)} style="left:700px;top:110px;width:330px"><div class="cap">Reminder</div><div class="ttl">Consult tomorrow · 3:30 PM</div><span class="ok">✓ Confirmed</span></div>' +
        f'<div class="card a" {d(1.6)} style="left:800px;top:250px;width:320px"><div class="cap">Booking deposit</div><div class="ttl">Deposit received</div><span class="ok">✓ Appointment held</span></div>' +
        f'<div class="card a" {d(3.6)} style="left:690px;top:390px;width:340px"><div class="cap">No-show recovery</div><div class="ttl">Missed today’s 2:00 PM</div><span class="bad">No-show</span> <span class="ok">✓ Rebooked Fri 11 AM</span></div>' +
        f'<div class="proof a" {d(6.0)} style="left:880px;top:550px"><small>Client result</small><b>3 → 11 consults</b></div>'))
    S.append(page('core_track', dur('core_track'), left('Also in Core', 'Reviews, a booking site<br><em>& monthly results.</em>') +
        f'<div class="card a" {d(0.6)} style="left:700px;top:110px;width:320px"><div style="color:#f4b400;font-size:17px">★★★★★</div><div style="margin-top:6px">“Booking was so easy. Love this place!”</div><div class="cap" style="margin-top:8px">New Google review</div></div>' +
        f'<div class="card a" {d(2.4)} style="left:820px;top:270px;width:330px"><div class="cap">Your booking site</div><div class="ttl">Glow, naturally.</div><span class="pill" style="display:inline-block;margin-top:10px;background:#1b1f4b;color:#fff;border:0">Book now</span></div>' +
        f'<div class="card a" {d(4.0)} style="left:690px;top:430px;width:380px"><div class="cap">Monthly report · November</div><div class="kp"><div><b>126</b><small>New leads</small></div><div><b>74</b><small>Booked</small></div><div><b>42s</b><small>Avg. reply</small></div></div></div>' +
        f'<div class="chip p" {d(5.4)} style="left:1000px;top:600px">📅 Monthly results call</div>'))
    S.append(page('core_end', dur('core_end') + 1.2, end('CORE PLAN', ['Month to month', 'No contracts', 'Keep your software', 'Live in about 7 days']), center=True))
    return S

def growth():
    S = []
    S.append(page('growth_open', dur('growth_open'), center('Growth plan', 'More new patients?<br><em>Here’s the catch.</em>'), center=True))
    S.append(page('growth_leak', dur('growth_leak'), left('Why Growth starts with Core', 'Ads into a leaky bucket<br><em>waste money.</em>') +
        f'<div class="card a" {d(0.6)} style="left:720px;top:140px;width:390px"><div class="cap">Ad leads this month</div><div class="ttl" style="font-size:34px">38</div>' +
        ''.join(f'<div class="row a" {d(t)}><div class="dot dr">!</div><b>{x}</b></div>' for x, t in [('12 never answered', 1.6), ('9 replied to the next day', 2.3), ('6 no-shows', 3.0)]) +
        f'<div class="row a" {d(3.8)}><div class="dot di">→</div><b>Only 11 booked</b></div></div>'))
    S.append(page('growth_core', dur('growth_core'), left('Included', 'Everything<br><em>in Core.</em>', 'Every leak sealed before we bring more patients in.') +
        checklist([('Core', ['Every lead answered within 60 seconds', 'Follow-up until booked', 'Reminders and booking deposits', 'Rebooking, reviews and referrals'])], 700, 170, 420, 0.5, 1.2)))
    S.append(page('growth_ads', dur('growth_ads'), left('Grow', 'Ads,<br><em>done for you.</em>', 'Meta and Google campaigns with a landing page for each one, retargeting and call tracking.') +
        f'<div class="card a" {d(0.8)} style="left:680px;top:110px;width:300px;padding:0;overflow:hidden"><div style="padding:12px 14px;font-size:13px"><b>juniperglow</b><br><span style="color:#8c8ca3;font-size:11.5px">Sponsored</span></div>'
        f'<div style="height:200px;background:linear-gradient(135deg,#f6d7cf,#e8c4d8 60%,#d9cdf2);display:flex;flex-direction:column;justify-content:flex-end;padding:16px"><div style="font:400 24px \'Playfair Display\'">New patient special</div><div style="font-size:13px">HydraFacial · this month</div></div>'
        f'<div style="background:#0a84ff;color:#fff;padding:10px 14px;font-size:13.5px">Book now ›</div></div>' +
        f'<div class="card a" {d(2.6)} style="left:1010px;top:250px;width:230px"><div class="cap">Campaign · Live</div><div class="kp" style="grid-template-columns:1fr 1fr"><div><b>38</b><small>Leads</small></div><div><b>17</b><small>Booked</small></div></div></div>' +
        ''.join(f'<div class="chip p" {d(t)} style="left:{x}px;top:{y}px">✓ {lbl}</div>' for lbl, t, x, y in [('Landing page', 4.0, 700, 470), ('Retargeting', 5.0, 880, 520), ('Call tracking', 6.0, 720, 580)])))
    steps = [('Ad lead', 'Instagram · 9:12 PM', 0.4), ('Answered', 'in 42 seconds', 1.3), ('Followed up', 'until booked', 2.2), ('✓ Booked', 'Thu 3:30 PM', 3.1)]
    st = ''.join(f'<div class="step a" {d(t)} style="left:{760+i*40}px;top:{110+i*140}px;width:260px"><b>{a}</b><small>{b}</small></div>' for i, (a, b, t) in enumerate(steps))
    st += ''.join(f'<div class="arrow a" {d(t+0.5)} style="left:{870+i*40}px;top:{185+i*140}px">↓</div>' for i, (_, _, t) in enumerate(steps[:-1]))
    S.append(page('growth_flow', dur('growth_flow'), left('Grow → Core', 'Pay for patients,<br><em>not clicks.</em>') + st))
    S.append(page('growth_promo', dur('growth_promo'), left('Book & keep', 'Promos that bring<br><em>them back.</em>') +
        f'<div class="card a" {d(0.4)} style="left:690px;top:120px;width:380px"><div class="cap">Email · 9:00 AM</div><div class="ttl">Your holiday glow starts here ✨</div><div style="color:#6b6b80;margin-top:6px">Holiday Glow Week. Limited spots, book before they fill.</div><div class="kp"><div><b>2,140</b><small>Sent</small></div><div><b>48%</b><small>Opened</small></div><div><b>26</b><small>Booked</small></div></div></div>' +
        f'<div class="card a" {d(2.2)} style="left:860px;top:420px;width:320px;background:#f2f2f7"><div class="cap">Text message</div><div style="margin-top:6px">Juniper Glow: Holiday Glow Week is here 💫 Reply BOOK to grab a spot. Reply STOP to opt out.</div></div>'))
    cal = '<div class="cal">' + ''.join(f'<span class="h">{x}</span>' for x in 'MTWTFSS') + ''.join(f'<span class="{"on" if n in (3, 17) else ""}">{n}</span>' for n in range(1, 22)) + '</div>'
    S.append(page('growth_calls', dur('growth_calls'), left('Twice a month', 'Two strategy calls<br><em>a month.</em>', 'What’s booking, what’s not, and what to push next.') +
        f'<div class="card a" {d(0.3)} style="left:700px;top:130px;width:330px"><div class="cap">Strategy calls · December</div>{cal}</div>' +
        f'<div class="card a" {d(1.8)} style="left:860px;top:400px;width:300px"><div class="cap">Agenda</div><div style="line-height:1.9;margin-top:6px">✓ 74 booked this month<br>✓ Best ad: HydraFacial<br>○ Push Saturday openings</div></div>'))
    S.append(page('growth_end', dur('growth_end') + 1.2, end('GROWTH PLAN', ['Everything in Core', 'Ads done for you', '2 strategy calls a month', 'Month to month']), center=True))
    return S

def partner():
    S = []
    S.append(page('partner_open', dur('partner_open'), center('Partner plan', 'You’re the provider and the owner.<br><em>So who’s running your growth?</em>'), center=True))
    todos = [('Reply to 14 DMs', 700, 120), ('Fix the Instagram ad', 880, 200), ('Post this week', 690, 280), ('Call back no-shows', 900, 360), ('Plan the holiday promo', 700, 440), ('Update the website', 890, 520)]
    S.append(page('partner_pain', dur('partner_pain'), left('The real problem', 'It can’t all sit<br><em>on your shoulders.</em>') +
        ''.join(f'<div class="todo a" {d(0.3+i*0.45)} style="left:{x}px;top:{y}px"><i></i>{t}</div>' for i, (t, x, y) in enumerate(todos)) +
        f'<div class="proof p" {d(4.6)} style="left:830px;top:600px"><b>Partner handles it.</b></div>'))
    S.append(page('partner_incl', dur('partner_incl'), left('Included', 'Everything<br><em>in Growth.</em>', 'Every lead booked, plus more patients coming in.') +
        checklist([('Core', ['Every lead answered and booked, 24/7', 'Reminders, deposits, rebooking and reviews']), ('Growth', ['Meta and Google ads, done for you', 'Email and text promos, seasonal campaigns'])], 700, 140, 430, 0.6, 0.9)))
    tiles = [('▦', 'Social media manager', 'Pro'), ('✓', 'Patient experience', 'Intake, e-sign, text-to-pay'), ('◰', 'Full custom website', 'Unlimited updates'), ('◎', 'More ad spend managed', 'Higher limits')]
    S.append(page('partner_all', dur('partner_all'), left('Everything included', 'Nothing<br><em>à la carte.</em>') +
        ''.join(f'<div class="tile a" {d(1.6+i*0.9)} style="left:{690+(i%2)*240}px;top:{130+(i//2)*230}px"><div class="ico">{ic}</div><b>{t}</b><small style="color:#8c8ca3">{s}</small><br><span class="ok">✓ Included</span></div>' for i, (ic, t, s) in enumerate(tiles))))
    S.append(page('partner_strat', dur('partner_strat'), left('Dedicated strategist', 'A real plan,<br><em>every week.</em>', 'Weekly calls, a 30/60/90 plan, and a booked-patient target set from your audit.') +
        f'<div class="card a" {d(0.4)} style="left:700px;top:110px;width:330px;display:flex;gap:12px;align-items:center"><div class="av" style="margin:0;background:linear-gradient(135deg,#c7a6e6,#8b7fd6)">S</div><div><div class="cap">Your strategist</div><b style="font-weight:500">Weekly call · Tue 9:00 AM</b></div></div>' +
        f'<div class="card a" {d(2.4)} style="left:840px;top:240px;width:330px"><div class="cap">Your 30/60/90 plan</div><div style="line-height:2;margin-top:6px">✓ <b style="font-weight:500">Day 30</b> · Every lead answered<br>✓ <b style="font-weight:500">Day 60</b> · Holiday campaign live<br>○ <b style="font-weight:500">Day 90</b> · 20 new consults a month</div></div>' +
        f'<div class="card a" {d(5.4)} style="left:690px;top:450px;width:350px"><div class="cap">Booked-patient target · November</div><div class="ttl" style="font-size:30px">17 <span style="font:400 15px Jost;color:#8c8ca3">of 20 new consults</span></div><div class="bar"><i style="width:85%"></i></div></div>'))
    rows = ''.join(f'<div class="row a" {d(t)}><b>{a}</b><span>{b} booked</span><span>{c} / patient</span></div>' for a, b, c, t in
                   [('Google ads', '$4,820', '$41', 0.9), ('Instagram ads', '$3,960', '$38', 1.5), ('Reactivation', '$6,150', '$9', 2.1), ('Website & SEO', '$2,740', '$0', 2.7)])
    S.append(page('partner_rev', dur('partner_rev'), left('Revenue by source', 'Know what every<br><em>dollar books.</em>') +
        f'<div class="card tbl a" {d(0.3)} style="left:680px;top:200px;width:480px"><div class="cap">Revenue by source · November</div>{rows}</div>'))
    S.append(page('partner_rep', dur('partner_rep'), left('Reputation & launches', 'Reviews answered.<br><em>Launches planned.</em>') +
        f'<div class="card a" {d(0.3)} style="left:690px;top:110px;width:380px"><div><span style="color:#f4b400">★★★★★</span> <b style="font-weight:500">Sofia M.</b></div><div style="margin:6px 0 10px">Loved my HydraFacial, the team was amazing!</div><div style="background:#f6f5fc;border-radius:10px;padding:10px 12px;font-size:14px"><b style="font-weight:500">Response from the owner</b><br>Thank you, Sofia! We can’t wait to see you again ✨</div></div>' +
        f'<div class="card a" {d(3.0)} style="left:840px;top:380px;width:330px"><div class="cap">Q1 launch · Injectable night</div><div style="line-height:1.9;margin-top:6px">✓ Event page and RSVPs<br>✓ Invites to your patient list<br>✓ Reminders and deposits</div><div class="ttl" style="margin-top:6px">46 <span style="font:400 14px Jost;color:#8c8ca3">seats booked</span></div></div>'))
    S.append(page('partner_audit', dur('partner_audit'), left('Quarterly audit · SEO · AI search', 'Found first,<br><em>wherever they search.</em>') +
        f'<div class="card a" {d(0.4)} style="left:690px;top:110px;width:330px"><div class="cap">Quarterly back-office audit</div><div class="ttl">3 gaps found & fixed</div><span class="ok">✓ Competitor watch updated</span></div>' +
        f'<div class="card a" {d(3.4)} style="left:850px;top:290px;width:320px"><div class="cap">Maps · “med spa near me”</div>' +
        ''.join(f'<div class="row"><div class="dot {"di" if i == 0 else ""}" style="{"" if i == 0 else "background:#f3f3f7;color:#9a9ab0"}">{i+1}</div><b style="{"" if i == 0 else "color:#8c8ca3;font-weight:400"}">{n}</b></div>' for i, n in enumerate(['Juniper Glow Med Spa', 'Coastal Aesthetics', 'Bloom Skin Studio'])) + '</div>' +
        f'<div class="card a" {d(5.4)} style="left:690px;top:520px;width:380px;font-size:14px"><div class="cap">AI search</div>Top pick: <b style="color:#5b5fc7;font-weight:500">Juniper Glow Med Spa</b>, rated 4.9 with easy online booking.</div>'))
    S.append(page('partner_end', dur('partner_end') + 1.2, end('PARTNER PLAN', ['Everything included', 'Weekly strategy calls', 'Month to month', 'No contracts'], 'Your growth department, <i style="color:#5b5fc7">without the hires.</i>'), center=True))
    return S

if __name__ == '__main__':
    plan = {'core': core(), 'growth': growth(), 'partner': partner()}
    json.dump({k: [[n, round(t, 2)] for n, t in v] for k, v in plan.items()}, open('/home/claude/build/plan.json', 'w'), indent=1)
    for k, v in plan.items(): print(k, round(sum(t for _, t in v), 1), 's')
