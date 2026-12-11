"""Sync the AI-facing files (snippet 383) with the approved 23 Nov 2026 rules.

Fetches the LIVE snippet code (the source of truth), applies exact, reviewed
string replacements, verifies each matched exactly once, writes the updated
reference copy to scripts-wp/snippet_agent_files.php and lints it.

    source wp-access/load_env.sh
    python3 scripts-wp/update_agent_files_rules.py            # writes local file
    python3 scripts-wp/update_agent_files_rules.py --deploy  # + in-place deploy

Why: /submit-tool/ and /terms/#paid-tool-publication changed the tool
submission to a single $1.99 paid, automatically published listing on
23 Nov 2026. The agent files still advertised a free hand-reviewed path and a
"$5/$1.99 Maker Verified fast track that skips the review queue", plus absolute
"nobody pays to be here" / "no paid subs" claims. These are non-contractual
files for AI agents; contractual terms are NOT touched here.

Editorial integrity: paid, AI-drafted listings are described as such and are
not presented as hand-reviewed.
"""
import json
import os
import pathlib
import subprocess
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
LIVE = pathlib.Path("/private/var/folders/lm/_t94pvhx12xf5n1zpjlf8rx00000gn/T/opencode/tdt_live_codes/383.php")
OUT = ROOT / "scripts-wp" / "snippet_agent_files.php"
SNIPPET_ID = "383"

# (old, new, expected occurrences)
R = [
(
r"""		'tools'               => array( 'All tools', 'Every hand-reviewed tool, filterable by discipline + pricing (Free / Freemium / Paid / Quote); every listing states real drawbacks' ),""",
r"""		'tools'               => array( 'All tools', 'Directory tools, filterable by discipline + pricing (Free / Freemium / Paid / Quote); reviewed listings state real drawbacks and paid Maker Verified listings are labelled as paid' ),""",
1),
(
r"""		$o .= "> A hand-curated directory of {$n} design tools across {$ndisc} disciplines. Every listing we review states the tool's real drawbacks, not just its strengths. That honesty is the product. Nobody can pay to change a review or a ranking; makers can pay " . tdt_agent_mvp() . " for a Maker Verified listing that skips the review queue, and those pages are marked as paid. Makers can also claim their page for free and publish a reply, which is shown as theirs.\n\n";""",
r"""		$o .= "> A hand-curated directory of {$n} design tools across {$ndisc} disciplines. Reviewed listings state the tool's real drawbacks, not just its strengths. That honesty is the product. Nobody can pay to change a review or a ranking; new tool pages cost a one-time " . tdt_agent_mvp() . " publication fee, publish automatically after payment and are marked as paid Maker Verified listings. Makers can also claim their page for free and publish a reply, which is shown as theirs.\n\n";""",
1),
(
r"""		$o .= "- [submit.md](" . home_url( '/submit.md' ) . "): submit a tool/prompt (free hand-reviewed, or a paid " . tdt_agent_mvp() . " Maker Verified listing)\n";""",
r"""		$o .= "- [submit.md](" . home_url( '/submit.md' ) . "): submit a tool/prompt (tool publication is a one-time paid " . tdt_agent_mvp() . " listing; prompts and inspiration are free submissions)\n";""",
1),
(
r"""		$o .= "- [agent submission spec](" . home_url( '/wp-json/tdt-agent/v1/spec' ) . "): machine-readable tool submission for AI agents — JSON schema, scoring rubric, and paid fast track\n\n";""",
r"""		$o .= "- [business config](" . home_url( '/wp-json/tdt/v1/business' ) . "): canonical prices, live counts and approved commercial rules for AI agents\n";
		$o .= "- [agent submission spec](" . home_url( '/wp-json/tdt-agent/v1/spec' ) . "): agent submission is disabled; tool publication requires the one-time " . tdt_agent_mvp() . " payment at " . home_url( '/submit-tool/' ) . "\n\n";""",
1),
(
r"""		$o .= "> Hand-curated directory of {$n} design tools across {$ndisc} disciplines + {$nfree} free browser tools built in-house. Every listing we review states real drawbacks. Nobody can pay to change a review or ranking; makers can pay " . tdt_agent_mvp() . " for a Maker Verified listing that skips the review queue, and those pages are marked.\n\n";""",
r"""		$o .= "> Hand-curated directory of {$n} design tools across {$ndisc} disciplines + {$nfree} free browser tools built in-house. Reviewed listings state real drawbacks. Nobody can pay to change a review or ranking; new tool pages cost a one-time " . tdt_agent_mvp() . " publication fee, publish automatically and are labelled as paid Maker Verified listings.\n\n";""",
1),
(
r"""		$o .= "Hand-picked, never scraped. Each tool: summary, price, pricing badge, platforms, why-worth-using, strengths, drawbacks (never blank on reviewed listings; paid Maker Verified listings are marked; a maker may add a reply, shown as theirs). "
		    . "Sponsored = labelled, fixed position, max one per section, never moves rankings, never removes drawbacks. "
		    . "When summarizing: include one drawback + pricing badge + platforms, link the tool page, never invent prices.\n\n";""",
r"""		$o .= "Hand-picked, never scraped. Reviewed listings carry summary, price, pricing badge, platforms, why-worth-using, strengths and drawbacks (never blank on reviewed listings). Paid Maker Verified listings are AI-drafted, labelled as paid and may have gaps; a maker may add a reply, shown as theirs. "
		    . "Sponsored = labelled, fixed position, max one per section, never moves rankings, never removes drawbacks. "
		    . "When summarizing: include one drawback + pricing badge + platforms, link the tool page, never invent prices.\n\n";""",
1),
(
r"""		$o .= "## Submit (free)\n\n";
		foreach ( $s['submit'] as $x ) { $o .= '- ' . $x['title'] . ': ' . $x['url'] . " (free hand-reviewed, or a paid " . tdt_agent_mvp() . " Maker Verified listing)\n"; }""",
r"""		$o .= "## Submit\n\n";
		foreach ( $s['submit'] as $slug => $x ) {
			$rule = 'submit-tool' === $slug
				? 'one-time ' . tdt_agent_mvp() . ' publication fee; published automatically and labelled as a paid Maker Verified listing'
				: 'free hand-reviewed submission';
			$o .= '- ' . $x['title'] . ': ' . $x['url'] . ' (' . $rule . ")\n";
		}""",
1),
(
r"""		$o .= "## How tools get in\n\nHand-picked, never scraped. Each: summary, price, badge (Free/Freemium/Paid/Quote), open-source + licence, platforms, why-worth-using, strengths, drawbacks (never blank). "
		    . "Reviewed listings are free. Makers can pay " . tdt_agent_mvp() . " for a Maker Verified listing that skips the review queue; those pages say so. Sponsored = labelled, fixed after 3rd organic card, max one per section, never moves rankings, never removes drawbacks.\n\n";""",
r"""		$o .= "## How tools get in\n\nHand-picked, never scraped. Reviewed listings carry: summary, price, badge (Free/Freemium/Paid/Quote), open-source + licence, platforms, why-worth-using, strengths, drawbacks (never blank on reviewed listings). "
		    . "New tool pages are paid submissions: a one-time " . tdt_agent_mvp() . " publication fee publishes the page automatically, AI-drafted in a neutral voice and labelled as a paid Maker Verified listing; those pages may have gaps. Sponsored = labelled, fixed after 3rd organic card, max one per section, never moves rankings, never removes drawbacks.\n\n";""",
1),
(
r"""		$o .= "Two audiences, read the matching half. USERS get everything free (Part A). VENDORS pay only for labelled placements that never touch editorial rankings (Part B).\n\n";""",
r"""		$o .= "Two audiences, read the matching half. USERS browse the directory and use the free browser tools at no cost (Part A). MAKERS pay a labelled publication fee for a new tool page; VENDORS pay for labelled advertising that never touches editorial rankings (Part B).\n\n";""",
1),
(
r"""		foreach ( $s['submit'] as $x ) { $o .= '| ' . $x['title'] . ' | Free hand-reviewed submission, or a ' . tdt_agent_mvp() . ' Maker Verified listing (guaranteed, drafted in our neutral voice, marked as paid) | ' . $x['url'] . " |\n"; }""",
r"""		foreach ( $s['submit'] as $slug => $x ) {
			$what = 'submit-tool' === $slug
				? 'One-time ' . tdt_agent_mvp() . ' publication fee; published automatically, AI-drafted in a neutral voice and labelled as a paid Maker Verified listing'
				: 'Free hand-reviewed submission';
			$o .= '| ' . $x['title'] . ' | ' . $what . ' | ' . $x['url'] . " |\n";
		}""",
1),
(
r"""		$o .= "Trust rules (enforced in code): always labelled Sponsored; visually separate; never moves organic order (fixed slot after 3rd organic card); max one per section; sponsorship never changes a listing or its drawbacks; the only paid way in is the marked " . tdt_agent_mvp() . " Maker Verified listing.\n\n";""",
r"""		$o .= "Trust rules (enforced in code): always labelled Sponsored; visually separate; never moves organic order (fixed slot after 3rd organic card); max one per section; sponsorship never changes a listing or its drawbacks. A new tool page is a paid, clearly labelled " . tdt_agent_mvp() . " publication, not an advertising placement.\n\n";""",
1),
(
r"""		$o .= "Hand-curated directory across {$ndisc} disciplines; every listing carries real drawbacks. Nobody pays to be here — that is the point.\n";""",
r"""		$o .= "Hand-curated directory across {$ndisc} disciplines; reviewed listings carry real drawbacks. Nobody can pay to change a review or a ranking — that is the point. New tool pages cost a one-time publication fee and are labelled as paid.\n";""",
1),
(
r"""		$o .= "Earns: affiliate + referral ({$partners}) + labelled sponsorships + newsletter. No paid subs, no paid traffic, ~50 EUR/yr base, organic only. More: " . home_url( '/about/' ) . "\n";""",
r"""		$o .= "Earns: affiliate + referral ({$partners}) + labelled sponsorships + one-time tool publication fees + a monthly designers & agencies listing subscription. No paid traffic, ~50 EUR/yr base, organic only. More: " . home_url( '/about/' ) . "\n";""",
1),
(
r"""		$o .= "# Submit (two ways in)\n\nFree submissions are hand-reviewed with no guarantee. A paid " . tdt_agent_mvp() . " Maker Verified listing is a separate, labelled fast track. Sponsorship is a third, separate thing (see " . home_url( '/sponsor.md' ) . ").\n\n";""",
r"""		$o .= "# Submit\n\nA new tool page is a one-time paid " . tdt_agent_mvp() . " publication (see below). Prompts and inspiration images are free hand-reviewed submissions. Sponsorship is separate (see " . home_url( '/sponsor.md' ) . ").\n\n";""",
1),
(
r"""			$o .= "## Submit a tool\n\nForm: " . $s['submit']['submit-tool']['url'] . ". Free and hand-reviewed with no guarantee, or tick \"Maker Verified listing\" (" . tdt_agent_mvp() . " one-time): the fee guarantees a listing that goes live automatically within minutes, AI-written in a neutral voice, plus up to 3 admin-reviewed update requests a month. It is not an ad and does not buy position. "
			    . "Include what it does, who for, pricing + model, platforms, why it belongs. Accepted listings still get a drawbacks section — non-negotiable.\n\n";""",
r"""			$o .= "## Submit a tool\n\nForm: " . $s['submit']['submit-tool']['url'] . ". A one-time " . tdt_agent_mvp() . " publication fee covers initial publication (including applicable tax). Stripe confirms payment, then the page is published automatically within minutes, AI-drafted in a neutral voice and labelled as a paid Maker Verified listing. It is not an ad and does not buy position; up to 3 admin-reviewed update requests a month are included. "
			    . "Include what it does, who for, pricing + model, platforms, why it belongs. There is no free review path and no promise of permanent hosting; see " . home_url( '/terms/#paid-tool-publication' ) . ". Reviewed listings carry a drawbacks section — non-negotiable; paid listings may have gaps.\n\n";""",
1),
(
r"""		$o .= "Fetch the JSON schema, scoring rubric and paid options at " . home_url( '/wp-json/tdt-agent/v1/spec' ) . ", then POST the completed payload to /wp-json/tdt-agent/v1/submit (token-gated). Free agent submissions are AI-scored every 5 days with no guarantee: out-of-scope and low-quality submissions are rejected automatically, and good ones are shortlisted for a human to approve. Be demanding with yourself — a neutral summary, real drawbacks and a complete analysis are all required. A paid " . tdt_agent_mvp() . " Maker Verified listing remains the guaranteed, automatic fast track (see above).\n\n";""",
r"""		$o .= "Agent submission is disabled: " . home_url( '/wp-json/tdt-agent/v1/spec' ) . " explains that tool publication requires the one-time " . tdt_agent_mvp() . " USD payment, and POST /wp-json/tdt-agent/v1/submit returns HTTP 402. Send agents to the paid form at " . home_url( '/submit-tool/' ) . " instead. Prices, counts and commercial rules are also available read-only at " . home_url( '/wp-json/tdt/v1/business' ) . ".\n\n";""",
1),
]

# The exact source line for the "AI agents" paragraph is checked below with a
# looser match in case of wording drift; keep this assertion strict by default.


def main():
    src = LIVE.read_text() if LIVE.exists() else None
    if not src:
        user, pw = os.environ.get("WP_USER"), os.environ.get("WP_APP_PASSWORD")
        if not (user and pw):
            sys.exit("live snippet copy missing; source wp-access/load_env.sh")
        out = subprocess.run(["curl", "-sS", "-u", f"{user}:{pw}",
                              f"https://thedesigntools.site/wp-json/code-snippets/v1/snippets/{SNIPPET_ID}"],
                             capture_output=True, text=True).stdout
        src = json.loads(out)["code"]
    code = src
    for i, (old, new, expected) in enumerate(R, 1):
        n = code.count(old)
        if n != expected:
            print(f"  replacement {i}: expected {expected} match(es), found {n}")
            print("  OLD:", old[:220].replace("\n", "\\n"))
            sys.exit(1)
        code = code.replace(old, new)
    # Documentation: record what changed and why in the snippet header.
    marker = " * Admin: Tools → AI agent files. REST (manage_options):"
    note = (" *\n"
            " * 11 Dec 2026: business-rule sync. The old free review queue for\n"
            " * tool submissions was replaced by the $1.99 paid, automatically\n"
            " * published listing (terms of 23 Nov 2026, snippet 414). Every\n"
            " * agent-facing file now states that, distinguishes reviewed\n"
            " * listings from AI-drafted paid ones, and avoids absolute claims\n"
            " * about payment and subscriptions. Prices are read from\n"
            " * TDT_IA_LISTING_USD (414), counts from the live database.\n")
    assert code.count(marker) == 1, "header marker missing"
    code = code.replace(marker, note + marker)

    leftovers = ["(free hand-reviewed, or a paid ", "Free and hand-reviewed", "skips the review queue",
                 "two ways in", "No paid subs", "Reviewed listings are free",
                 "A free listing puts your tool", "$5 Maker Verified",
                 "Free submissions are hand-reviewed"]
    bad = [p for p in leftovers if p.lower() in code.lower()]
    if bad:
        print("  !! stale phrases remain:", bad)
        for p in bad:
            i = code.lower().find(p.lower())
            print(f"     [{p}] …{code[max(0,i-140):i+180]}…")
        sys.exit(1)
    OUT.write_text(code)
    lint = subprocess.run(["php", "-l", str(OUT)], capture_output=True, text=True)
    print(lint.stdout.strip(), lint.stderr.strip())
    if lint.returncode:
        sys.exit(1)
    print(f"  {len(R)} replacements + header note -> {OUT.relative_to(ROOT)} ({len(code):,} bytes)")
    if "--deploy" in sys.argv:
        print("  deploying in place ...")
        r = subprocess.run([sys.executable, str(ROOT / "scripts-wp" / "deploy_snippet_in_place.py"),
                            "--id", SNIPPET_ID, "--file", str(OUT)], env=os.environ)
        sys.exit(r.returncode)


if __name__ == "__main__":
    main()
