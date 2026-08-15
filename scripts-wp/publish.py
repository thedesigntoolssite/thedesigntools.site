import json, subprocess, sys, tempfile, os, re

URL = "https://thedesigntools.site/wp-json/wsp-mcp/v1/mcp"
TOKEN = os.environ.get("WP_MCP_TOKEN", "")  # export WP_MCP_TOKEN (WebSensePro MCP key)
SESSION = {"id": None}


def call(method, params=None, rid=1):
    body = {"jsonrpc": "2.0", "id": rid, "method": method}
    if params is not None:
        body["params"] = params

    fd, path = tempfile.mkstemp(suffix=".json")
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        json.dump(body, f)

    hdr = tempfile.mktemp(suffix=".hdr")
    cmd = [
        "curl", "-s", "-D", hdr, "-X", "POST", URL,
        "-H", "Authorization: Bearer " + TOKEN,
        "-H", "Content-Type: application/json",
        "-H", "Accept: application/json, text/event-stream",
        "--data-binary", "@" + path, "--max-time", "90",
    ]
    if SESSION["id"]:
        cmd += ["-H", "Mcp-Session-Id: " + SESSION["id"]]

    out = subprocess.run(cmd, capture_output=True, text=True, stdin=subprocess.DEVNULL)
    os.unlink(path)

    try:
        with open(hdr, encoding="utf-8", errors="replace") as f:
            m = re.search(r"(?im)^mcp-session-id:\s*(\S+)", f.read())
        if m:
            SESSION["id"] = m.group(1)
        os.unlink(hdr)
    except OSError:
        pass

    txt = out.stdout.strip()
    # Strip SSE framing if the server replies as text/event-stream
    if txt.startswith("event:") or txt.startswith("data:"):
        txt = "\n".join(
            l[5:].strip() for l in txt.splitlines() if l.startswith("data:")
        )
    if not txt:
        # Notifications legitimately return 202 with no body.
        if method.startswith("notifications/"):
            return None
        raise SystemExit("empty response; stderr=" + out.stderr[:500])
    return json.loads(txt)


def handshake():
    call("initialize", {
        "protocolVersion": "2025-06-18",
        "capabilities": {},
        "clientInfo": {"name": "claude-code", "version": "1.0"},
    }, 1)
    call("notifications/initialized")


def tool(name, args, rid=9):
    res = call("tools/call", {"name": name, "arguments": args}, rid)
    # The server drops sessions aggressively; re-handshake once and retry.
    if "error" in res and "Session" in str(res["error"].get("message", "")):
        SESSION["id"] = None
        handshake()
        res = call("tools/call", {"name": name, "arguments": args}, rid)
    if "error" in res:
        return {"_error": res["error"]}
    content = res.get("result", {}).get("content", [])
    for c in content:
        if c.get("type") == "text":
            try:
                return json.loads(c["text"])
            except Exception:
                return {"_text": c["text"]}
    return res.get("result", {})


# handshake
call("initialize", {
    "protocolVersion": "2025-06-18",
    "capabilities": {},
    "clientInfo": {"name": "claude-code", "version": "1.0"},
}, 1)
try:
    call("notifications/initialized")
except Exception:
    pass

action = sys.argv[1]

if action == "inspect":
    res = call("tools/list", None, 2)
    for t in res["result"]["tools"]:
        if t["name"] in ("wsp_create_post", "wsp_update_post", "wsp_get_posts"):
            print("===", t["name"], "===")
            print(json.dumps(t.get("inputSchema", {}), indent=1)[:1800])

elif action == "cats":
    print(json.dumps(tool("wsp_get_categories", {}), indent=1)[:2000])

elif action == "mkcat":
    print(json.dumps(tool("wsp_create_category", {
        "name": "Guides",
        "slug": "guides",
        "description": "Practical, fact-checked guides to design and engineering tooling.",
    }), indent=1)[:1500])

elif action == "posts":
    print(json.dumps(tool("wsp_get_posts", {"per_page": 20, "status": "any"}), indent=1)[:4000])

elif action == "create":
    html = open(sys.argv[2], encoding="utf-8").read()
    args = {
        "title": "MCP Servers for Design & Engineering",
        "content": html,
        "status": "publish",
        "slug": "mcp-servers-designers-engineers-cad",
        "excerpt": (
            "Which design and CAD MCP servers are official and which are community "
            "projects. Figma, Adobe, Blender, Rhino, FreeCAD and Onshape - honestly compared."
        ),
    }
    if len(sys.argv) > 3:
        args["categories"] = [int(sys.argv[3])]
    print(json.dumps(tool("wsp_create_post", args), indent=1)[:3000])

elif action == "update":
    pid = int(sys.argv[2])
    html = open(sys.argv[3], encoding="utf-8").read()
    print(json.dumps(tool("wsp_update_post", {"id": pid, "content": html}), indent=1)[:2000])
