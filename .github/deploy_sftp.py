"""Upload only the files that changed since the last deploy, over SFTP (no shell needed).
Keeps a list of file fingerprints on the server (public_html/.deploy-manifest).
Never touches server-only data: .env is written from the secret, uploads/logs/sessions/lock stay."""
import hashlib, os, subprocess, sys, shutil, fnmatch

HOST, USER = os.environ["SSH_HOST"], os.environ["SSH_USER"]
REMOTE = "public_html"
SKIP = [".git/*", ".github/*", "tests/*", "node_modules/*", "database/*.sqlite", "storage/logs/*.log",
        "storage/framework/sessions/*", "storage/framework/cache/data/*", "storage/framework/views/*",
        "storage/app/installed.lock", "storage/app/private/*", "public/uploads/products/*",
        "public/uploads/rfqs/*", "public/uploads/media/*", ".deploy-manifest", "_upload/*"]

def lftp(cmds, check=True):
    # Password goes through the LFTP_PASSWORD environment variable, never on a command line.
    script = "set sftp:auto-confirm yes; set net:max-retries 8; set net:timeout 45; set net:reconnect-interval-base 5; set net:reconnect-interval-max 30; set sftp:max-packets-in-flight 16; set cmd:fail-exit yes; " \
             f"open --env-password -u {USER} sftp://{HOST}; " + cmds
    r = subprocess.run(["lftp", "-c", script], capture_output=True, text=True, env={**os.environ, "LFTP_PASSWORD": os.environ["SSHPASS"]})
    if check and r.returncode != 0:
        print(r.stdout[-3000:], r.stderr[-3000:].replace(os.environ["SSHPASS"], "***")); sys.exit(r.returncode)
    return r

def skipped(p):
    return any(fnmatch.fnmatch(p, s) for s in SKIP)

new = {}
for root, dirs, files in os.walk("."):
    for f in files:
        p = os.path.relpath(os.path.join(root, f), ".").replace(os.sep, "/")
        if skipped(p): continue
        new[p] = hashlib.sha1(open(p, "rb").read()).hexdigest()

old = {}
if lftp(f"get {REMOTE}/.deploy-manifest -o old-manifest.txt", check=False).returncode == 0 and os.path.exists("old-manifest.txt"):
    for line in open("old-manifest.txt"):
        if "  " in line:
            h, p = line.rstrip("\n").split("  ", 1); old[p] = h
changed = [p for p, h in new.items() if old.get(p) != h]
removed = [p for p in old if p not in new and not skipped(p)]
print(f"{len(new)} files, {len(changed)} to upload, {len(removed)} to remove{' (first deploy)' if not old else ''}")

if changed:
    shutil.rmtree("_upload", ignore_errors=True)
    for p in changed:
        os.makedirs(os.path.dirname(os.path.join("_upload", p)) or "_upload", exist_ok=True)
        shutil.copy2(p, os.path.join("_upload", p))
    lftp(f"mirror -R --no-perms --parallel=4 _upload/ {REMOTE}/")
    shutil.rmtree("_upload")
for i in range(0, len(removed), 200):
    lftp("; ".join(f'rm -f "{REMOTE}/{p}"' for p in removed[i:i + 200]), check=False)
# Folders Laravel writes into (their contents are never uploaded, so make sure they exist).
lftp("; ".join(f"mkdir -p -f {REMOTE}/{d}" for d in ["storage/framework/sessions", "storage/framework/views", "storage/framework/cache/data",
     "storage/logs", "storage/app/public", "bootstrap/cache", "public/uploads/products", "public/uploads/rfqs", "public/uploads/media"]), check=False)
# Cloudways puts a sample index.php in public_html; the site lives in public/, so remove it.
if not os.path.exists("index.php"):
    lftp(f"rm -f {REMOTE}/index.php", check=False)
lftp(f"chmod 600 {REMOTE}/.env", check=False)
with open("new-manifest.txt", "w") as m:
    for p in sorted(new): m.write(f"{new[p]}  {p}\n")
lftp(f"put new-manifest.txt -o {REMOTE}/.deploy-manifest")
print("Upload complete")
