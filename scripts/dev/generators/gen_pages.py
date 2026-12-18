import importlib.util, sys
spec=importlib.util.spec_from_file_location("sc","scaffold.py"); sc=importlib.util.module_from_spec(spec); sys.modules["sc"]=sc; sys.argv=["x"]; spec.loader.exec_module(sc)
pages=[e for e in sc.ENTRIES if e.kind=="page" and "url" in e.meta]
ORDER=["Public, auth and checkout","Account","Learner","MindGames","Parent","Teacher / EdNet","School","Judge","Sponsor","Tutor","Creator","Admin (staff)","Errors"]
def grp(u):
    if u.startswith("(error"): return "Errors"
    for k,n in [("/learn","Learner"),("/play","MindGames"),("/parent","Parent"),("/teach","Teacher / EdNet"),("/school","School"),("/admin","Admin (staff)"),("/account","Account"),("/judge","Judge"),("/tutor","Tutor"),("/sponsor","Sponsor"),("/creator","Creator")]:
        if u==k or u.startswith(k+"/"): return n
    return "Public, auth and checkout"
groups={}
for e in pages: groups.setdefault(grp(e.meta["url"]),[]).append(e)
out=[]
for g in ORDER:
    items=sorted(groups.get(g,[]),key=lambda e:e.meta["url"])
    if not items: continue
    out.append(f"### {g} ({len(items)})\n\n| URL | Purpose | Roles | Phase · step |\n|---|---|---|---|")
    out+=[f"| `{e.meta['url']}` | {e.desc} | {e.meta['roles']} | {e.phase} · {e.step} |" for e in items]
    out.append("")
open("docs/workflows.md","a").write("\n".join(out))
std=[("staff","dashboard layout, tables, filters, audit trail, confirmation modals"),("public","header, footer, cards, call-to-action buttons, FAQ"),
     ("learner","dashboard layout, band theme, progress ring, badges, empty states"),("guardian","dashboard layout, child switcher, charts, tables"),
     ("teacher","dashboard layout, tables, filters, modals, AI draft panel"),("school_admin","dashboard layout, tables, CSV upload, invoices")]
def parts(r):
    for k,v in std:
        if k in r: return v
    return "dashboard layout, tables, forms"
pf=["# IQSkool — Page Features","","> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current (from the plan; regenerated from page headers by `scripts/docs-pages.php` once pages are built)",
"> Purpose: what every frontend and backend page shows and does, and its building blocks. Related: [workflows.md](./workflows.md) · [dashboards.csv](./dashboards.csv) · [dashboards-backend.csv](./dashboards-backend.csv)","",
"Every page uses the layout for its role (`templates/header.php` + `footer.php` for public pages; `templates/dashboard-layout.php` with the role menu for dashboards), escapes output with `e()`, shows empty and error states, and has a feature test in `tests/Feature/Pages/`.",""]
for g in ORDER:
    items=sorted(groups.get(g,[]),key=lambda e:e.meta["url"])
    if not items: continue
    pf.append(f"## {g}\n\n| URL | File | Shows and does | Main building blocks | Step |\n|---|---|---|---|---|")
    pf+=[f"| `{e.meta['url']}` | `{e.path}` | {e.desc} | {parts(e.meta['roles'])} | {e.step} |" for e in items]
    pf.append("")
open("docs/page-features.md","w").write("\n".join(pf))
print(len(pages))
