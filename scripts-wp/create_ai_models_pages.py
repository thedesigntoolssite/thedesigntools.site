"""Create the /ai-models/ section pages (Phase 1 IA).

Idempotent: pages are matched by (parent slug, slug); existing pages get their
content updated only when it differs, so re-running is safe.

    export WP_USER=... WP_APP_PASSWORD=...
    python3 scripts-wp/create_ai_models_pages.py --dry-run
    python3 scripts-wp/create_ai_models_pages.py --apply

Parent: the existing /ai-models/ page (slug "ai-models"). Every child URL is
therefore crawlable with no custom rewrite rules:

    /ai-models/{text,image,speech,music,video}/
    /ai-models/best/  +  /ai-models/best/{use-case}/
    /ai-models/compare/  /ai-models/submit/  /ai-models/changelog/
    /ai-models/methodology/
"""
import argparse
import base64
import json
import os
import ssl
import sys
import urllib.error
import urllib.request

BASE = "https://thedesigntools.site/wp-json/wp/v2"
UA = ("Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0 Safari/537.36")

try:
    import certifi
    SSL_CTX = ssl.create_default_context(cafile=certifi.where())
except ImportError:
    SSL_CTX = ssl.create_default_context()

HUB = "ai-models"

# slug -> (title, excerpt, content)
# Excerpts double as the meta description (snippet 10 falls back to the
# excerpt for pages), so each is a complete ~155-char sentence.
PAGES = {
    "text": (
        "AI Text Models: Writing, Chat & Summarising",
        "The text models worth using for drafting, rewriting and chat, with live "
        "per-million-token pricing and an honest note on what each one is bad at.",
        """<p class="tdt-lede">Text models draft, rewrite, summarise and answer. These are the ones creatives actually use, with live pricing and the catch spelled out.</p>

<p>Two very different prices hide behind "AI writing". Tools like ChatGPT, Claude and Gemini charge a flat monthly seat — predictable, and usually worth it. The API rates below are what you pay per million tokens: cheap for a short rewrite, expensive fast if you paste a whole manuscript into every message. Every figure is fetched from a public pricing dataset and stamped with the time we last checked it.</p>

[ai_models modality="text"]

<h2>How to pick a text model</h2>
<ul>
<li><strong>Long documents or a whole codebase?</strong> Context window is the spec that matters — 1M tokens beats 200K, and the difference shows up in the price.</li>
<li><strong>Bulk work (labels, alt text, cleanup)?</strong> Use the cheap small models. A mini model at $0.25 input does this work at a tenth of the frontier price.</li>
<li><strong>Client work with sensitive material?</strong> Check the provider's data terms before you paste it in, and prefer a model whose API contract says your input is not used for training.</li>
</ul>

<p>Comparing two models directly? <a href="/ai-models/compare/">Put them side by side</a> — pricing, context window, licence and integrations on one screen.</p>
""",
    ),
    "image": (
        "AI Image Models for Designers & Marketers",
        "Compare AI image generators — GPT Image, FLUX, Midjourney and more — by "
        "cost per image, licence for commercial work, and what each does badly.",
        """<p class="tdt-lede">Image models turn a sentence into a picture. The right one depends on what you are making — and on whether you are allowed to sell the result.</p>

<p>Price per image varies more than any other modality: open-weight models are free to run (if you have the hardware), API models charge per image or per image-token, and seat-based products like Midjourney charge a flat monthly fee with no API at all. We show the unit next to every number, because "$40" means nothing until you know it is per million image tokens.</p>

[ai_models modality="image"]

<h2>Before you use an image model for client work</h2>
<ul>
<li><strong>Licence beats quality.</strong> An open-weights model can still be non-commercial. "Free to download" and "free to sell work from" are different things — every model here carries that distinction.</li>
<li><strong>Text in images is a skill gap.</strong> Only some models render legible lettering; on the rest, logos and posters need the type set afterwards.</li>
<li><strong>Resolution and editing differ.</strong> Generating is one thing; inpainting, style reference and transparent backgrounds are separate features, and not every model has them.</li>
</ul>

<p>Short on time? <a href="/ai-models/best/best-for-logo-design/">Best AI for logo design</a> picks three and explains the trade-offs.</p>
""",
    ),
    "speech": (
        "AI Speech Models: Voice Generation & Transcription",
        "Text-to-speech and speech-to-text models compared — voices, languages, "
        "voice cloning, and the real cost per minute of audio.",
        """<p class="tdt-lede">Two jobs live under "speech": turning text into a voice (TTS) and turning audio into text (transcription). The pricing models are completely different, so we never mix them.</p>

<p>Voice generation is billed per character or per credit, which makes a 60-second voiceover cost real money at long-form lengths — and makes cloning a client's voice a decision with a price attached. Transcription is the opposite: fractions of a cent per second, cheap enough that the only reason to run it locally is privacy, not cost. Every rate below shows its unit.</p>

[ai_models modality="speech"]

<h2>What to check before you ship a voice</h2>
<ul>
<li><strong>Commercial rights on the free tier</strong> — most free tiers forbid monetised videos or watermark the audio.</li>
<li><strong>Voice cloning consent</strong> — cloning your own voice is a fun demo; cloning a client's needs their permission in writing.</li>
<li><strong>Latency</strong> — irrelevant for a pre-recorded narration, decisive for a live assistant.</li>
</ul>

<p>Writing a narration script? <a href="/ai-models/best/best-for-voiceover/">Best AI for voiceovers</a> compares the leading options on cost per finished minute.</p>
""",
    ),
    "music": (
        "AI Music & Audio Models",
        "AI music generators compared — full songs, samples and stems — with "
        "commercial-rights notes and what each one does poorly.",
        """<p class="tdt-lede">AI music has split into two products that look similar and behave nothing alike: full songs with vocals, and sample/loop generators for producers.</p>

<p>Song tools (Suno, Udio and the like) charge a subscription and grant commercial rights only on paid tiers — check that before a client deliverable goes out. Sample tools are mostly open-weight: free to run, murkier provenance, and built for loops rather than finished tracks. We state which is which, and what the licence actually permits.</p>

[ai_models modality="music"]

<h2>Picking a music model</h2>
<ul>
<li><strong>Music for a video?</strong> You need length control and stems, not just a good hook.</li>
<li><strong>Commercial release?</strong> The licence on the tier you are on decides whether you can distribute it — free tiers usually say no.</li>
<li><strong>Running it yourself?</strong> Open-weights music models need a serious GPU and produce rougher output than the commercial services.</li>
</ul>
""",
    ),
    "video": (
        "AI Video Models for Ads, Social & Storyboards",
        "Compare AI video generators — Veo, Runway, Sora and open weights — by "
        "cost per second, max length, resolution and commercial licence.",
        """<p class="tdt-lede">Video is the most expensive modality by a distance: most models bill per second of output, so a 10-second clip can cost more than a hundred images.</p>

<p>The sticker price is only half the story. Max clip length, whether audio comes included, image-to-video control, lip-sync and resolution all decide whether a model fits your task — a product b-roll shot and a 30-second ad need different things. We list the specs that matter and the price with its unit, so a 10-second comparison takes seconds.</p>

[ai_models modality="video"]

<h2>What actually matters in a video model</h2>
<ul>
<li><strong>Cost per finished second</strong> — iteration is where the bill grows. A model that needs six takes costs six times the sticker price.</li>
<li><strong>Clip length and resolution</strong> — a 5-second 720p cap is fine for motion tests, useless for an ad.</li>
<li><strong>Audio and lip-sync</strong> — only some models generate sound; adding it later is another tool and another bill.</li>
</ul>

<p>Need a short product clip? <a href="/ai-models/best/best-for-product-video/">Best AI for product video</a> narrows it to three.</p>
""",
    ),
    "best": (
        "Best AI for the Job — Task-by-Task Picks",
        "The best AI model for each creative task — logos, voiceovers, product "
        "video, social content and more, chosen with the trade-offs spelled out.",
        """<p class="tdt-lede">"Which AI should I use?" is the wrong question. The useful one is "which AI should I use <em>for this</em>?" — so these pages are organised by task, not by vendor.</p>

<p>Each pick states what the model costs for that specific job, what it is genuinely bad at, and the licence terms that decide whether you can use the output for client work. No winner is named without naming the catch.</p>

<h2>Best AI by task</h2>
<ul>
<li><a href="/ai-models/best/best-for-logo-design/">Best AI for logo design &amp; branding</a></li>
<li><a href="/ai-models/best/best-for-voiceover/">Best AI for voiceovers &amp; podcasts</a></li>
<li><a href="/ai-models/best/best-for-product-video/">Best AI for product video</a></li>
</ul>

<p>Or skip straight to the numbers: <a href="/ai-models/">browse every model with live pricing</a>, or <a href="/ai-models/compare/">compare two side by side</a>.</p>
""",
    ),
    "best-for-logo-design": (
        "Best AI for Logo Design",
        "The best AI models for logos and branding, with cost per concept, "
        "licence limits and why AI output still needs a vector clean-up.",
        """<p class="tdt-lede">AI is fast at logo concepts and bad at finished logos. Used well it saves a day of exploration; used as a shortcut to delivery it hands the client a raster file nobody can print.</p>

<h2>Our pick</h2>
<p><strong>GPT Image</strong> for concepting — it follows a written brief most closely and renders legible text, which is exactly what a wordmark needs. <strong>FLUX (open weights)</strong> when you want unlimited iterations and the licence permits your use. <strong>Midjourney</strong> when raw aesthetic quality matters more than following instructions.</p>

[ai_models use_case="logo-design"]

<h2>What this task actually costs</h2>
<p>Ten concepts is a realistic first pass. On a per-image API model that is a few dollars; on a seat-based tool it is part of a flat monthly fee. The calculator on each model page shows both.</p>

<h2>The catches, out loud</h2>
<ul>
<li>Output is raster. A logo needs vectorising — AI does not deliver SVG, and a client logo in PNG is a problem waiting to happen.</li>
<li>Text rendering breaks on long or unusual names; the last letter is the usual casualty.</li>
<li>Trademark clearance is not something an image model does. Distinctiveness has to be checked by a human.</li>
<li>Some open-weights licences are non-commercial — check before invoicing for the work.</li>
</ul>

<p>See also: <a href="/ai-models/best/best-for-product-video/">best AI for product video</a> · <a href="/ai-models/image/">all image models</a>.</p>
""",
    ),
    "best-for-voiceover": (
        "Best AI for Voiceovers & Podcasts",
        "The best AI voice models for narration, ads and podcasts — cost per "
        "finished minute, cloning rights and which free tiers watermark output.",
        """<p class="tdt-lede">A good AI voiceover is now indistinguishable from a hired read for most ads. The differences that still matter are cost per finished minute, cloning rights and what the free tier is allowed to do.</p>

<h2>Our pick</h2>
<p><strong>ElevenLabs</strong> for quality and voice cloning — the benchmark most people compare against, billed per character, so long narration needs watching. <strong>Kokoro (open weights)</strong> for budget narration you can run free on a laptop. <strong>Whisper</strong> for the other direction: transcription, not synthesis, at fractions of a cent per minute.</p>

[ai_models use_case="voiceover"]

<h2>What this task actually costs</h2>
<p>A minute of finished narration is roughly 750 characters. At $0.18 per 1,000 characters that is about $0.14 a minute on the API — trivial for one video, noticeable across a 40-episode podcast. Subscription tiers bundle this into a monthly credit pool; we show which is cheaper at your volume.</p>

<h2>The catches, out loud</h2>
<ul>
<ul>
<li>Free tiers usually watermark the audio or forbid monetised use — that kills it for client work.</li>
<li>Cloning a real person's voice needs their consent. Full stop.</li>
<li>Prosody still gives machines away on emotional or very short reads; listen before you ship.</li>
</ul>

<p>See also: <a href="/ai-models/speech/">all speech models</a> · <a href="/ai-models/compare/">compare side by side</a>.</p>
""",
    ),
    "best-for-product-video": (
        "Best AI for Product Video",
        "The best AI video models for product clips and ads — cost per 10-second "
        "clip, max resolution, audio included and licence for commercial use.",
        """<p class="tdt-lede">Product video is where AI bills hurt: per-second pricing means every re-take is charged again, so the cheapest model per second is not always the cheapest finished clip.</p>

<h2>Our pick</h2>
<p><strong>Veo</strong> when the clip needs native audio — you pay per second and the audio saves a step. <strong>Runway</strong> when the work needs an editing suite around the model rather than raw generation, at the cost of credit-based pricing that is hard to predict. <strong>Open-weights video models</strong> when you have the GPU and the volume — free per clip, expensive in hardware and setup.</p>

[ai_models use_case="product-video"]

<h2>What this task actually costs</h2>
<p>A 10-second 1080p clip is the working unit here. On a per-second API model it is a fixed number you can multiply by your take count; on credit-based plans, credits-per-second varies by resolution, so the effective rate is what we calculate. Every estimate on this site shows its arithmetic.</p>

<h2>The catches, out loud</h2>
<ul>
<li>Per-second pricing punishes iteration — budget for the takes, not the final cut.</li>
<li>Max clip length caps at 5–10 seconds on most models; a 30-second ad means stitching clips, which shows.</li>
<li>Product accuracy is still unreliable: logos, labels and exact colours drift between takes.</li>
</ul>

<p>See also: <a href="/ai-models/video/">all video models</a> · <a href="/ai-models/best/">all best-AI guides</a>.</p>
""",
    ),
    "compare": (
        "Compare AI Models Side by Side",
        "Put two to four AI models side by side — pricing, capabilities, "
        "licence and integrations in one table, with a shareable link.",
        """<p class="tdt-lede">Pick up to four models and see the differences that matter: what a real task costs, what each can do, and what you are allowed to do with the output.</p>

<p>The table is rendered on our server, so it works without JavaScript and every comparison has a link you can share. When models come from different categories (say a text model next to an image model), we compare them on cost-per-task rather than pretending per-token prices are comparable.</p>

<h2>Start with the catalogue</h2>
<p>Tick <em>Compare</em> on any model below, then open the comparison. Or jump straight to a pre-made matchup from the <a href="/ai-models/">full list</a>.</p>

[ai_models]

<p>Not sure which fits your task? <a href="/ai-models/best/">Start from the best-AI guides</a> instead.</p>
""",
    ),
    "submit": (
        "Submit an AI Model",
        "Submit an AI model, tool or API to The Design Tools — what we need, how "
        "we verify it, and what happens after you send it.",
        """<p class="tdt-lede">Missing a model you use? Send it over. Submissions are read by a human, checked against the provider's own pricing page, and published with a source link.</p>

<p><strong>What we need:</strong> the model name, who makes it, an official URL, what it does (text, image, speech, music, video) and — most importantly — the pricing page URL. If we cannot verify a price against a public source, we publish "Not disclosed" rather than a guess.</p>

<h2>What happens next</h2>
<ul>
<li>We check the URL and the pricing page — usually within a few days.</li>
<li>Approved models get a full entry: specs, licence, cost-per-task estimate and source links.</li>
<li>Providers and creators are welcome to submit their own — tick the box when you do, and you can request corrections later.</li>
</ul>

<p>Submitting a design <em>tool</em> rather than a model? That belongs on <a href="/submit-tool/">Submit a tool</a>.</p>

<h2>Prefer to check our working first?</h2>
<p>See <a href="/ai-models/methodology/">how we verify prices and specs</a>, or browse <a href="/ai-models/">every model we have listed</a>.</p>
""",
    ),
    "changelog": (
        "AI Model Pricing Changes & Updates",
        "Every price change, new model and deprecation we have recorded across "
        "text, image, speech, music and video AI — dated and sourced.",
        """<p class="tdt-lede">AI pricing moves faster than any other software category. This page records what changed, when we noticed, and where the new number came from.</p>

<p>We snapshot prices on every verified change: what the old price was, what it is now, and the source we checked. Small, validated changes publish automatically; anything large — a price rise over 30%, a model that disappears, a feed we cannot parse — is held for a human to confirm before it goes live.</p>

[ai_model_changelog]

<h2>Why the dates matter</h2>
<p>Every model page carries a <em>last verified</em> date. If a page says "verified 3 days ago", the number was checked against the provider or a public pricing feed three days ago. Anything older than our 14-day cycle gets re-checked by the next run, or flagged.</p>

<p>See <a href="/ai-models/methodology/">how we collect and verify this data</a> for the full process.</p>
""",
    ),
    "methodology": (
        "How We Verify AI Model Prices & Specs",
        "Our methodology for collecting, checking and sourcing AI model pricing, "
        "capabilities and licences — including what we refuse to guess.",
        """<p class="tdt-lede">Every price and spec on this site carries a source and a date. This page explains where the data comes from, how often it is checked, and what happens when we cannot verify something.</p>

<h2>Where the data comes from</h2>
<ol>
<li><strong>Public machine-readable pricing feeds</strong> — including the LiteLLM pricing dataset, refreshed on a schedule. These give us API rates per token, per image and per second.</li>
<li><strong>Provider pricing and docs pages</strong> — for everything a feed does not cover: subscriptions, credit packs, free-tier limits, licences.</li>
<li><strong>Manual entries and community submissions</strong> — accepted only with a URL we can re-check.</li>
</ol>

<h2>What we never do</h2>
<ul>
<li>We do not estimate a price we cannot source. Unknown shows as <strong>Not disclosed</strong>.</li>
<li>We do not mix editorial opinion with benchmark data — our own ratings are labelled as such, third-party scores link to their source.</li>
<li>We do not silently overwrite good data with a bad parse. Large or surprising changes go to human review first.</li>
</ul>

<h2>Cost-per-task estimates</h2>
<p>Headline "cost per task" numbers are calculated from published rates using fixed, editable assumptions (for example: a 1,000-word article is 200 input + 1,400 output tokens). Each estimate shows its arithmetic and the assumption behind it. They are estimates — the provider's own calculator is the final word.</p>

<h2>Corrections</h2>
<p>Spotted something wrong? Every model page has a <em>Suggest an edit</em> link, and providers can <a href="/ai-models/submit/">submit or claim a listing</a>. Corrections with a source are prioritised.</p>

<p>Browse the results: <a href="/ai-models/">all AI models</a> · <a href="/ai-models/changelog/">recent pricing changes</a>.</p>
""",
    ),
}


def auth():
    u, p = os.environ.get("WP_USER"), os.environ.get("WP_APP_PASSWORD")
    if not u or not p:
        sys.exit("Set WP_USER and WP_APP_PASSWORD first.")
    return {"Authorization": "Basic " + base64.b64encode(f"{u}:{p}".encode()).decode()}


def req(path, headers, method="GET", payload=None):
    data = json.dumps(payload).encode() if payload is not None else None
    r = urllib.request.Request(BASE + path, data=data, method=method)
    r.add_header("User-Agent", UA)
    for k, v in headers.items():
        r.add_header(k, v)
    if data:
        r.add_header("Content-Type", "application/json")
    try:
        with urllib.request.urlopen(r, timeout=60, context=SSL_CTX) as resp:
            return resp.status, json.loads(resp.read().decode())
    except urllib.error.HTTPError as e:
        body = e.read().decode()[:400]
        try:
            return e.code, json.loads(body)
        except json.JSONDecodeError:
            return e.code, {"_raw": body}
    except Exception as e:  # noqa: BLE001 — surfaced verbatim in the run log
        return 0, {"_err": str(e)[:200]}


def clean_html(html):
    """REST strips shortcodes server-side; compare on the stored source."""
    return " ".join(html.split())


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--apply", action="store_true")
    ap.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()
    h = auth()

    code, me = req("/users/me?context=edit", h)
    if code != 200:
        sys.exit(f"Auth failed: HTTP {code} {str(me)[:150]}")
    print(f"authenticated as {me.get('slug')}\n")

    # Index every page once (idempotency key = parent+slug).
    existing = {}
    page = 1
    while True:
        code, batch = req(f"/pages?per_page=100&page={page}&status=any&context=edit", h)
        if code != 200 or not isinstance(batch, list) or not batch:
            break
        for p in batch:
            existing[(p.get("parent"), p["slug"])] = p
        if len(batch) < 100:
            break
        page += 1

    hub = next((p for (par, s), p in existing.items() if par == 0 and s == HUB), None)
    if not hub:
        sys.exit("Parent page /ai-models/ not found.")
    hub_id = hub["id"]
    print(f"parent: /{HUB}/ (id {hub_id})\n")

    plan = []
    best = existing.get((hub_id, "best"))
    for slug, (title, excerpt, content) in PAGES.items():
        parent = hub_id
        path = f"/{HUB}/{slug}/"
        if slug.startswith("best-"):
            if not best:
                parent = None  # resolved in the loop after 'best' is created
            else:
                parent = best["id"]
            path = f"/{HUB}/best/{slug}/"
        # Models/Tools switcher on every child, same as the hub.
        plan.append((path, slug, parent, title, excerpt, "[ai_nav]\n\n" + content))

    created = updated = unchanged = 0
    for path, slug, parent, title, excerpt, content in plan:
        if parent is None:
            best = existing.get((hub_id, "best"))
            if not best:
                print(f"  CREATE  {path}  ({title})")
                created += 1
                continue
            parent = best["id"]
        cur = existing.get((parent, slug))
        if not cur:
            if not args.apply:
                print(f"  CREATE  {path}  ({title})")
                created += 1
                continue
            payload = {
                "title": title, "slug": slug, "parent": parent,
                "status": "publish", "content": content, "excerpt": excerpt,
            }
            code, body = req("/pages", h, "POST", payload)
            if code not in (200, 201):
                print(f"  FAIL    {path}: HTTP {code} {str(body.get('code') or body)[:120]}")
                continue
            print(f"  created {path} (id {body['id']})")
            if slug == "best":
                best = body
                # children created later in this same run parent to it
            existing[(parent, slug)] = body
            created += 1
            continue

        raw = cur.get("content", {}).get("raw", "")
        same = (clean_html(raw) == clean_html(content)
                and title == cur["title"]["raw"]
                and clean_html(cur.get("excerpt", {}).get("raw", "")) == clean_html(excerpt))
        if same:
            print(f"  ok      {path}")
            unchanged += 1
            continue
        if not args.apply:
            print(f"  UPDATE  {path}")
            updated += 1
            continue
        payload = {"title": title, "content": content, "excerpt": excerpt}
        code, body = req(f"/pages/{cur['id']}", h, "POST", payload)
        if code != 200:
            print(f"  FAIL    {path}: HTTP {code} {str(body.get('code') or body)[:120]}")
            continue
        print(f"  updated {path}")
        updated += 1

    print(f"\ncreated {created}, updated {updated}, unchanged {unchanged}")
    if not args.apply:
        print("dry run — re-run with --apply to write.")


if __name__ == "__main__":
    main()
