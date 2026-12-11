"""Deploy a PHP snippet IN PLACE with a real code-level rollback.

    source wp-access/load_env.sh
    python3 scripts-wp/deploy_snippet_in_place.py --id 383 --file scripts-wp/snippet_agent_files.php

Unlike deploy_snippet.py (built for the design-language CSS snippet), this:
  * keeps name/desc/scope/priority/active exactly as they were,
  * backs up the live code to scripts-wp/backups/ before writing,
  * verifies probes including machine-readable files and the paid-checkout
    interceptor on /submit-tool/,
  * restores the OLD CODE (not just deactivation) if anything regresses,
  * purges the LiteSpeed cache on success.

Read-only until the POST; no secrets are printed.
"""
import argparse
import json
import os
import pathlib
import subprocess
import sys
import time

BASE = "https://thedesigntools.site/wp-json/code-snippets/v1"
SITE = "https://thedesigntools.site"
USER = os.environ.get("WP_USER", "")
PW = os.environ.get("WP_APP_PASSWORD", "")
UA = "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120 Safari/537.36"
ROOT = pathlib.Path(__file__).resolve().parent.parent

HTML_PROBES = ["/", "/tools/", "/submit-tool/", "/advertise/", "/terms/", "/launch-week/"]
TEXT_PROBES = ["/llms.txt", "/sponsor.md", "/submit.md", "/llms-full.txt", "/about.md", "/product-review.md"]


def curl(method, url, payload=None):
    args = ["curl", "-sS", "-X", method, url, "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        fn = f"/private/var/folders/lm/_t94pvhx12xf5n1zpjlf8rx00000gn/T/opencode/tdt_deploy_payload.json"
        with open(fn, "w") as f:
            json.dump(payload, f)
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    try:
        # Never let a traceback echo argv: it contains the auth pair.
        out = subprocess.run(args, capture_output=True, text=True, stdin=subprocess.DEVNULL, timeout=50).stdout
    except (subprocess.TimeoutExpired, OSError):
        return {"_error": "timeout"}
    if fn:
        os.unlink(fn)
    try:
        return json.loads(out)
    except json.JSONDecodeError:
        return {"_raw": out[:400]}


def probe(path):
    try:
        r = subprocess.run(["curl", "-sSL", "--max-time", "35", "-A", UA, "-w", "\n@@%{http_code}",
                            f"{SITE}{path}?deployprobe={int(time.time())}"],
                           capture_output=True, text=True, timeout=40, stdin=subprocess.DEVNULL)
        body, _, code = r.stdout.rpartition("\n@@")
        return code.strip(), body
    except (subprocess.TimeoutExpired, OSError):
        return "000", ""


def survey(label):
    print(f"  {label}")
    ok = True
    for p in HTML_PROBES:
        code, body = probe(p)
        good = code == "200" and "<main" in body
        ok &= good
        print(f"    {'OK ' if good else 'BAD'} {code} main={'y' if '<main' in body else 'N'} {len(body):>8,} {p}")
    for p in TEXT_PROBES:
        code, body = probe(p)
        good = code == "200" and len(body) > 400
        ok &= good
        print(f"    {'OK ' if good else 'BAD'} {code} bytes={len(body):>7,} {p}")
    code, body = probe("/submit-tool/")
    interceptor = 'id="tdt-ia-js"' in body
    ok &= interceptor
    print(f"    {'OK ' if interceptor else 'BAD'} paid-checkout interceptor on /submit-tool/: {interceptor}")
    return ok


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--id", required=True)
    ap.add_argument("--file", required=True)
    ap.add_argument("--desc", default=None)
    args = ap.parse_args()
    if not USER or not PW:
        sys.exit("WP_USER / WP_APP_PASSWORD missing; source wp-access/load_env.sh")
    new_code = pathlib.Path(args.file).read_text()
    if "<?php" not in new_code[:200] and not new_code.lstrip().startswith("/*"):
        sys.exit("file does not look like a PHP snippet")
    # The Code Snippets REST API stores code WITHOUT the opening PHP tag and
    # strips a leading "<?php" on upload. Normalize here so the read-back
    # comparison matches what the API actually persists.
    if new_code.startswith("<?php"):
        new_code = new_code[len("<?php"):].lstrip("\r\n")

    before = curl("GET", f"{BASE}/snippets/{args.id}")
    if not before.get("id"):
        sys.exit(f"cannot read snippet {args.id}: {str(before)[:300]}")
    old_code = before.get("code", "")
    if old_code == new_code:
        print("live code already matches the file — nothing to deploy")
        return
    backup = ROOT / "scripts-wp" / "backups" / f"snippet_{args.id}_before_{time.strftime('%Y%m%d-%H%M%S')}.php"
    backup.parent.mkdir(exist_ok=True)
    backup.write_text(old_code)
    print(f"  backup: {backup.relative_to(ROOT)} ({len(old_code):,} bytes)")

    if not survey("BEFORE"):
        sys.exit("baseline unhealthy — refusing to deploy")

    def write(code, desc=None):
        payload = {
            "name": before.get("name", ""),
            "desc": desc if desc is not None else before.get("desc", ""),
            "code": code,
            "scope": before.get("scope", "global"),
            "priority": before.get("priority", 10),
            "active": bool(before.get("active", True)),
        }
        return curl("POST", f"{BASE}/snippets/{args.id}", payload)

    res = write(new_code, args.desc)
    if not res.get("id"):
        sys.exit(f"upload failed: {str(res)[:400]}")
    time.sleep(2)
    live = curl("GET", f"{BASE}/snippets/{args.id}")
    if live.get("code", "") != new_code:
        print("  !! live code did not match the upload — restoring")
        write(old_code)
        sys.exit(1)
    print(f"  snippet {args.id} code updated in place ({len(new_code):,} bytes)")

    if not survey("AFTER"):
        print("  !! regression — restoring previous code")
        write(old_code)
        time.sleep(2)
        survey("ROLLED BACK")
        sys.exit(1)

    curl("POST", f"{SITE}/wp-json/tdt/v1/purge")
    print(f"\nOK  snippet {args.id} deployed. Rollback: python3 {pathlib.Path(__file__).name} --id {args.id} --file {backup}")


if __name__ == "__main__":
    main()
