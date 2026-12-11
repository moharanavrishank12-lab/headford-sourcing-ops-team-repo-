"""End-to-end checks for HeadFord Ops (separate app). Needs Ops on :8124; the website on :8123 is optional (link checks skip without it)."""
import sys, re, json, urllib.request, urllib.parse, urllib.error, http.cookiejar, hmac, hashlib, struct, time, base64, os, html as htmlmod

O = "http://127.0.0.1:8124"; W = "http://127.0.0.1:8123"
TOKEN = "ops-test-token-0123456789abcdef0123456789"
fails, passes = [], 0
def check(c, m):
    global passes
    if c: passes += 1; print("ok  ", m)
    else: fails.append(m); print("FAIL", m)
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def req(op, method, path, data=None, follow=True):
    url = path if path.startswith("http") else O + path
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    r = urllib.request.Request(url, data=body, method=method)
    try:
        resp = op.open(r); return resp.status, resp.read().decode("utf-8", "replace"), resp.geturl()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), url
def tok(h): return re.search(r'name="_token" value="([^"]+)"', h).group(1)
def totp(secret):
    s = secret.replace(" ", "").upper(); key = base64.b32decode(s + "=" * (-len(s) % 8))
    hm = hmac.new(key, struct.pack(">Q", int(time.time() // 30)), hashlib.sha1).digest(); o = hm[19] & 15
    return "%06d" % ((struct.unpack(">I", hm[o:o + 4])[0] & 0x7fffffff) % 1000000)
def api(method, path, body=None, token=TOKEN):
    r = urllib.request.Request(O + path, data=(json.dumps(body).encode() if body is not None else None), method=method,
        headers={"Authorization": "Bearer " + token, "Accept": "application/json", "Content-Type": "application/json"})
    try:
        resp = urllib.request.urlopen(r); return resp.status, json.loads(resp.read())
    except urllib.error.HTTPError as e:
        return e.code, {}

# Private back office
g = client()
c, h, u = req(g, "GET", "/"); check("/login" in u, "guests are sent to login")
c, h, _ = req(g, "GET", "/robots.txt"); check("Disallow: /" in h, "search engines told to stay out")
r = urllib.request.urlopen(O + "/login"); check("noindex" in (r.headers.get("X-Robots-Tag") or "") and "DENY" in (r.headers.get("X-Frame-Options") or ""), "security headers on")
c, h, _ = req(g, "GET", "/login")
c, h, u = req(g, "POST", "/login", {"_token": tok(h), "email": "admin@headford-ops.local", "password": "wrong"})
check("wrong" in h.lower(), "wrong password refused")

a = client()
c, h, _ = req(a, "GET", "/login")
c, h, u = req(a, "POST", "/login", {"_token": tok(h), "email": "admin@headford-ops.local", "password": "ChangeMe@123"})
check("/password" in u and "Step 1 of 2" in h, "first login must change password")
c, h, u = req(a, "GET", "/work"); check("/password" in u, "nothing opens before the password is changed")
c, h, u = req(a, "POST", "/password", {"_token": tok(h), "current_password": "ChangeMe@123", "password": "short1", "password_confirmation": "short1"})
check("at least 10" in h, "weak password refused")
c, h, u = req(a, "POST", "/password", {"_token": tok(h), "current_password": "ChangeMe@123", "password": "OpsStrongPass2027", "password_confirmation": "OpsStrongPass2027"})
check("/two-factor" in u, "then 2-step login setup is required")
secret = re.search(r'class="secret">([^<]+)<', h).group(1).replace(" ", "")
c, h, u = req(a, "POST", "/two-factor", {"_token": tok(h), "code": "000000"}); check("did not match" in h, "wrong 2-step code refused")
c, h, u = req(a, "POST", "/two-factor", {"_token": tok(h), "code": totp(secret)}); check("Save your backup codes" in h, "2-step login turned on")
backup = re.findall(r"<span>([a-z0-9]{5}-[a-z0-9]{5})</span>", h)
c, h, u = req(a, "GET", "/"); check(c == 200 and "AI teams" in h, "dashboard opens after setup")

b = client()
c, h, _ = req(b, "GET", "/login")
c, h, u = req(b, "POST", "/login", {"_token": tok(h), "email": "admin@headford-ops.local", "password": "OpsStrongPass2027"})
check("/two-factor/check" in u, "next login asks for the 2-step code")
c, h, u = req(b, "GET", "/brain"); check("/two-factor/check" in u, "nothing opens without the code")
c, h, u = req(b, "POST", "/two-factor/check", {"_token": tok(h), "code": backup[0]}); check(u.rstrip("/") == O, "backup code works")

# Team API (Claude's door)
c, d = api("GET", "/api/teams/brain?team=scout", token="wrong-token-wrong-token-wrong-token-xx"); check(c == 404, "team API refuses a wrong secret")
c, d = api("GET", "/api/teams/brain?team=scout"); check(c == 200 and len(d["jiten_rules"]) >= 6 and len(d["playbook"]) >= 4, "brain served from Ops")
c, d = api("POST", "/api/teams/items", {"team": "scout", "items": [
    {"type": "factory", "title": "Agra Real Leather <script>alert(1)</script>", "status": "draft_ready", "score": 8,
     "data": {"city": "Agra", "source_url": "javascript:alert(2)", "public_email": "info@agrareal.example", "email_subject": "US brands looking for bag makers", "email_body": "Namaste"}}]})
check(c == 200 and d["created"] == 1, "team saves work into Ops")
c, d = api("POST", "/api/teams/items", {"team": "scout", "items": [{"type": "factory", "title": "X", "status": "approved"}]}); check(c == 422, "AI cannot approve its own work")
c, h, _ = req(a, "GET", "/work?team=scout"); check("Agra Real Leather &lt;script&gt;" in h and "<script>alert(1)" not in h, "work list is safe")
iid = re.search(r'/work/(\d+)"><b>Agra', h).group(1)
c, h, _ = req(a, "GET", f"/work/{iid}"); check('href="javascript' not in h, "unsafe AI links dropped")
c, h, _ = req(a, "POST", f"/work/{iid}", {"_token": tok(h), "status": "rejected", "jiten_note": "too generic", "email_subject": "a", "email_body": "b"}); check("Saved: Rejected" in h, "Jiten decides")
c, d = api("POST", "/api/teams/items", {"team": "scout", "items": [{"type": "factory", "title": "Agra Real Leather <script>alert(1)</script>", "status": "draft_ready"}]})
check(d.get("unchanged_jiten_decided") == 1, "AI cannot undo Jiten's decision")
c, d = api("POST", "/api/teams/notes/learnings", {"team": "scout", "lines": ["a", "b", "c", "d"]}); check(c == 422, "max 3 learnings per run")
c, d = api("POST", "/api/teams/notes/learnings", {"team": "scout", "lines": ["2026-12-10: CLE directory gave real factories"]}); check(d.get("added") == 1, "learning saved")
c, h, _ = req(a, "GET", "/brain"); check("CLE directory gave real factories" in h, "learning visible in Brain")
rid = re.findall(r'action="http://127\.0\.0\.1:8124/brain/(\d+)"', h)[0]
c, d = api("POST", "/api/teams/review", {"team": "scout", "remove_ids": [int(rid)]}); check(d.get("removed") == 0, "AI can never remove Jiten's rules")
c, d = api("POST", "/api/teams/runs", {"team": "scout", "summary": "researched 1", "needs_jiten": "approve 1 invite"})
c, d = api("GET", "/api/teams/runs?limit=5"); check(c == 200 and d["runs"] and d["runs"][0]["team"] == "scout", "daily log can be read for the daily report")
c, h, _ = req(a, "GET", "/"); check("approve 1 invite" in h, "dashboard shows what needs Jiten")

# Link to the website (only if the website test server is running)
try:
    urllib.request.urlopen(W + "/up", timeout=3); site = True
except Exception:
    site = False
if site:
    check("new buyer requests" in h, "dashboard shows the website's numbers over the secure link")
    c, d = api("POST", "/api/teams/items", {"team": "marketing", "items": [{"type": "guide", "title": "Block print cushion cover supplier", "status": "draft_ready",
        "data": {"slug": "block-print-cushion-cover-supplier", "meta_description": "Find a block print supplier.", "body": "## Jaipur\n\nText."}}]})
    c, h, _ = req(a, "GET", "/work?team=marketing"); gid = re.search(r'/work/(\d+)"><b>Block print', h).group(1)
    c, h, _ = req(a, "GET", f"/work/{gid}")
    c, h, _ = req(a, "POST", f"/work/{gid}/blog", {"_token": tok(h)})
    check("blog DRAFT" in h, "guide sent to the website as a blog draft")
    c2, h2, _ = req(client(), "GET", W + "/blog/block-print-cushion-cover-supplier"); check(c2 == 404, "draft not public on the website")
    # Factory Scout finds go to the website by themselves: fit = live, unclear = pending (hidden), no fit = never listed
    c, d = api("POST", "/api/teams/items", {"team": "scout", "items": [
        {"type": "factory", "title": "Ops Link Leathers", "status": "found", "score": 8, "data": {"city": "Agra", "state": "Uttar Pradesh", "category": "leather wallets", "gstin_check": "09AABPU3355R1ZY looks valid", "stage_fit": "go", "stage_reason": "small exporter to USA"}},
        {"type": "factory", "title": "Unclear Mills", "status": "found", "score": 7, "data": {"city": "Jaipur", "category": "cushion covers", "stage_fit": "later"}},
        {"type": "factory", "title": "Chemical Traders", "status": "found", "score": 7, "data": {"city": "Kanpur", "stage_fit": "no", "stage_reason": "sells chemicals"}},
        {"type": "factory", "title": "Low Score Traders", "status": "found", "score": 3, "data": {"city": "Agra"}}]})
    w = d.get("website", {}); check(c == 200 and w.get("sent", 0) >= 3 and w.get("live") == 1 and w.get("failed") == 0, "scout finds sent: fit live, unclear pending, no-fit kept off")
    c, d = api("POST", "/api/teams/factories/sync", {}); check(c == 200 and d["website"]["sent"] == 0, "nothing is sent twice")
    c2, h2, _ = req(client(), "GET", W + "/factories"); check("Ops Link Leathers" not in h2 and "factory, Agra" in h2, "live factory is public under its alias, real name hidden")
    c, h, _ = req(a, "GET", "/work?team=scout"); fid = re.search(r'/work/(\d+)"><b>Unclear Mills', h).group(1)
    c, h, _ = req(a, "GET", f"/work/{fid}"); check("Waiting" in h, "Ops shows the website state")
    c, h, _ = req(a, "POST", f"/work/{fid}/website", {"_token": tok(h)}); check("is live on the website" in h, "Jiten can put one live with one click")
    # SEO team: reads live search fields, its changes go live by themselves, Jiten can undo with one click
    c, d = api("GET", "/api/teams/seo/fields"); check(c == 200 and "seo.calculator.title" in d.get("fields", {}), "SEO team reads the live search fields")
    old = d["fields"]["seo.calculator.title"]["value"]
    c, d = api("POST", "/api/teams/items", {"team": "seo", "items": [
        {"type": "seo_change", "title": "Calculator title: lead with the search phrase", "status": "found", "data": {"field_key": "seo.calculator.title", "old_value": old, "new_value": "Landed cost calculator: India vs China", "reason": "main phrase first"}},
        {"type": "seo_change", "title": "Bad: too long", "status": "found", "data": {"field_key": "seo.home.title", "old_value": "x", "new_value": "y" * 80, "reason": "test"}},
        {"type": "seo_proposal", "title": "Add FAQ schema to how it works", "status": "draft_ready", "data": {"problem": "no FAQ schema", "fix": "add FAQPage", "impact": "rich result", "effort": "S"}}]})
    w = d.get("website", {}); check(c == 200 and w.get("applied") == 1 and w.get("failed") == 1, "SEO change applied, bad one refused by the website")
    c2, h2, _ = req(client(), "GET", W + "/landed-cost-calculator"); check("Landed cost calculator: India vs China" in h2, "SEO change is live on the website")
    c, h, _ = req(a, "GET", "/work?team=seo"); sid = re.search(r'/work/(\d+)"><b>Calculator title', h).group(1)
    c, h, _ = req(a, "GET", f"/work/{sid}"); check("Undo on website" in h, "Ops offers undo")
    c, h, _ = req(a, "POST", f"/work/{sid}/seo-undo", {"_token": tok(h)}); check("Undone" in h, "Jiten undoes an SEO change with one click")
    c2, h2, _ = req(client(), "GET", W + "/landed-cost-calculator"); check("Landed cost calculator: India vs China" not in h2, "old title is back after undo")
else:
    print("skip: website not running, link checks skipped")

print(f"\nPASSED: {passes}  FAILED: {len(fails)}")
for f in fails: print(" -", f)
sys.exit(1 if fails else 0)
