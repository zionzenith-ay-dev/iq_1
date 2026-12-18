#!/usr/bin/env python3
"""Planning model behind docs/bipnov-vs-iqskool.md (NGN millions). Run: python3 scripts/dev/generators/comparison/model.py"""
# Planning model for the Bipnov vs IQSkool comparison (all NGN, millions). Assumptions are printed in the doc.
FX = 1550  # NGN per USD (planning rate)
M = 1e6

# ---------- people (monthly loaded cost, NGN) ----------
iq_roles = [  # role, count, monthly cost, start month (Y1 m1 = Dec 2026), dev? (True) or ops? (False)
 ("Lead product developer / PM", 1, 2.0, 1, True), ("Tech lead / architect", 1, 2.5, 1, True),
 ("Full-stack PHP engineers", 3, 1.3, 1, True), ("Frontend / PWA engineer", 1, 1.1, 2, True),
 ("Product designer (child UX)", 1, 1.0, 1, True), ("QA engineer", 1, 0.8, 3, True),
 ("DevOps / SRE (shared)", 0.5, 1.6, 1, True), ("Game / realtime engineer", 1, 1.4, 5, True),
 ("ML engineer (self-hosted AI)", 1, 2.2, 5, True),
 ("Curriculum lead + subject authors", 6, 0.55, 1, True), ("Educator programmes lead + 2 instructional designers", 3, 0.65, 4, True),
 ("Customer success / support", 1.5, 0.35, 4, False), ("DPO + safeguarding lead (part-time)", 1, 0.5, 1, False),
]
bp_roles = [
 ("Tech lead", 1, 2.5, 1, True), ("Full-stack PHP engineers", 3, 1.3, 1, True), ("Junior developers", 2, 0.6, 1, True),
 ("Product owner / designer", 1, 1.5, 1, True), ("QA engineer", 1, 0.8, 1, True), ("DevOps (shared)", 0.5, 1.6, 1, True),
 ("Learning admin + content producers", 3, 0.6, 1, True),
 ("Support + community (Prokathon, mentoring)", 2, 0.4, 1, False), ("Delivery manager (outsourcing / TaaS)", 1, 1.2, 1, False),
 ("Finance & payouts officer", 1, 0.6, 1, False),
]
def people(roles, year, growth):
    dev = ops = 0.0
    for name, n, cost, start, isdev in roles:
        months = sum(1 for m in range(1, 13) if (year - 1) * 12 + m >= start)
        c = n * cost * months * growth ** (year - 1)
        if isdev: dev += c
        else: ops += c
    return dev, ops

# ---------- infrastructure and services (NGN m / year) ----------
def iq_infra(y):
    # Y1: staging 5 months, production 7 months; GPU: 1 inference GPU from month 10 (phase 2 start); Y2: 2 small + 2 large; Y3 reserved/owned mix
    hosting = {1: (5 * 200 + 7 * 900) * FX / M, 2: 12 * 1400 * FX / M, 3: 12 * 2200 * FX / M}[y]
    gpu = {1: 3 * 600 * FX / M, 2: 12 * 4800 * FX / M, 3: 12 * 6000 * FX / M}[y]
    msg = {1: 4.0, 2: 12.0, 3: 24.0}[y]          # SMS/WhatsApp/email
    tools = {1: 6.0, 2: 9.0, 3: 12.0}[y]         # monitoring, licences, pen test share, app stores
    content = {1: 8.0, 2: 15.0, 3: 20.0}[y]      # past-question licences, audio, video
    compliance = {1: 6.0, 2: 8.0, 3: 10.0}[y]    # DPIA, legal, pen test, insurance
    return hosting, gpu, msg, tools, content, compliance
def bp_infra(y):
    hosting = {1: 12 * 150 * FX / M, 2: 12 * 450 * FX / M, 3: 12 * 1100 * FX / M}[y]   # 1 VM → managed DB + CDN → 2 web nodes + Redis + object storage
    msg = {1: 1.5, 2: 4.0, 3: 8.0}[y]
    tools = {1: 4.0, 2: 6.0, 3: 8.0}[y]
    content = {1: 4.0, 2: 6.0, 3: 8.0}[y]
    compliance = {1: 3.0, 2: 4.0, 3: 6.0}[y]
    return hosting, 0.0, msg, tools, content, compliance

# ---------- revenue (NGN m) ----------
def ramp(a, b, months=12):
    return sum(a + (b - a) * i / (months - 1) for i in range(months))
iq_rev = {}
# Y1: live 7 months after GA (Jan 2027): MRR 0.5 → 8.0; Y2: 8 → 20; Y3: 20 → 40 (Ghana, Kenya, diaspora)
iq_rev[1] = {"Subscriptions (plans, Family, Teacher Pro, schools)": ramp(0.5, 8.0, 7),
             "EdNet courses (booked per course)": 6.0, "Resource Hub one-off items": 2.0,
             "Live tutoring commission (≈20% of bookings)": 1.5, "Olympiad entries + sponsorships": 4.0}
iq_rev[2] = {"Subscriptions (plans, Family, Teacher Pro, schools)": ramp(8.0, 20.0),
             "EdNet courses (booked per course)": 30.0, "Resource Hub one-off items": 10.0,
             "Live tutoring commission (≈20% of bookings)": 18.0, "Olympiad entries + sponsorships": 25.0}
iq_rev[3] = {"Subscriptions (plans, Family, Teacher Pro, schools)": ramp(20.0, 40.0),
             "EdNet courses (booked per course)": 70.0, "Resource Hub one-off items": 25.0,
             "Live tutoring commission (≈20% of bookings)": 50.0, "Olympiad entries + sponsorships": 60.0}
bp_rev = {}
bp_rev[1] = {"Memberships (Entry / Advance / Pro)": ramp(1.0, 7.0), "Courses and executive tracks": 30.0,
             "Accelerators and advisory": 18.0, "Outsourcing, agency and TaaS (platform share)": 20.0,
             "Ads, affiliates, Dev Mart, pro-body portals": 4.0}
bp_rev[2] = {"Memberships (Entry / Advance / Pro)": ramp(7.0, 18.0), "Courses and executive tracks": 70.0,
             "Accelerators and advisory": 45.0, "Outsourcing, agency and TaaS (platform share)": 70.0,
             "Ads, affiliates, Dev Mart, pro-body portals": 15.0}
bp_rev[3] = {"Memberships (Entry / Advance / Pro)": ramp(18.0, 35.0), "Courses and executive tracks": 120.0,
             "Accelerators and advisory": 90.0, "Outsourcing, agency and TaaS (platform share)": 160.0,
             "Ads, affiliates, Dev Mart, pro-body portals": 35.0}
PAY_FEE = 0.018   # blended Paystack fees (local 1.5% + ₦100 capped, some international 3.9%)

def summary(name, roles, infra, rev, growth):
    rows = []
    for y in (1, 2, 3):
        dev, ops_people = people(roles, y, growth)
        h, g, msg, tools, content, comp = infra(y)
        revenue = sum(rev[y].values())
        pay = revenue * PAY_FEE
        ops = ops_people + h + g + msg + tools + comp + pay
        dev_total = dev + content
        rows.append(dict(y=y, dev=dev_total, dev_people=dev, content=content, ops=ops, ops_people=ops_people, hosting=h, gpu=g,
                         msg=msg, tools=tools, comp=comp, pay=pay, revenue=revenue, contrib=revenue - dev_total - ops))
    return rows

iq = summary("IQSkool", iq_roles, iq_infra, iq_rev, 1.10)
bp = summary("Bipnov", bp_roles, bp_infra, bp_rev, 1.10)
f = lambda v: f"{v:,.1f}"
for name, rows, rev in [("IQSkool", iq, iq_rev), ("Bipnov", bp, bp_rev)]:
    print("==", name)
    for r in rows:
        print(r['y'], {k: f(v) if isinstance(v, float) else v for k, v in r.items()})
    for y in (1, 2, 3):
        print(y, {k: f(v) for k, v in rev[y].items()})
    print("3yr", f(sum(r['revenue'] for r in rows)), f(sum(r['dev'] for r in rows)), f(sum(r['ops'] for r in rows)), f(sum(r['contrib'] for r in rows)))

print("== sensitivity")
def scaled(rows, factor):
    out=[]
    for r in rows:
        rev = r['revenue'] * factor
        ops = r['ops'] - r['pay'] + rev * PAY_FEE
        out.append((rev, rev - r['dev'] - ops))
    return out
for name, rows, lo, hi in [("IQSkool", iq, 0.5, 2.0), ("Bipnov", bp, 0.6, 1.6)]:
    for fac in (lo, 1.0, hi):
        s = scaled(rows, fac)
        print(name, fac, [f(x[0]) for x in s], "3yr rev", f(sum(x[0] for x in s)), "3yr contrib", f(sum(x[1] for x in s)))
lean = [r['gpu'] for r in iq]
lean_gpu = {1: 3 * 600 * FX / M, 2: 12 * 1200 * FX / M, 3: 12 * 2400 * FX / M}
print("lean AI saving", [f(iq[i]['gpu'] - lean_gpu[i+1]) for i in range(3)], f(sum(iq[i]['gpu'] - lean_gpu[i+1] for i in range(3))))
# combined: shared services save 12% of combined dev+ops from Y2; cross-sell +5% revenue each from Y2
for y in (1,2,3):
    d = iq[y-1]['dev'] + bp[y-1]['dev']; o = iq[y-1]['ops'] + bp[y-1]['ops']; r = iq[y-1]['revenue'] + bp[y-1]['revenue']
    save = 0.0 if y == 1 else 0.12 * (d + o) * (0.5 if y == 2 else 1.0)
    cross = 0.0 if y == 1 else 0.05 * r
    print("combined", y, "rev", f(r), "dev+ops", f(d+o), "saving", f(save), "cross-sell", f(cross), "contrib", f(r + cross - d - o + save))
