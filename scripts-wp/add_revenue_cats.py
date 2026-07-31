"""Add the four high-affiliate-yield disciplines and populate them.

These categories were chosen for monetisation: AI tools, education, web builders,
and premium component kits all run generous affiliate programmes.
"""
import os, json, subprocess, tempfile

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
PW = os.environ["WP_APP_PASSWORD"]

P = {"Agency": 79, "Architect": 80, "Creative Director": 81, "Enterprise": 82,
     "Freelancer": 83, "Graphic Designer": 84, "Industrial Designer": 85,
     "Maker": 86, "Product Designer": 87, "Student": 88}


def api(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f); fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn: os.unlink(fn)
    try: return json.loads(r.stdout)
    except json.JSONDecodeError: return {"_raw": r.stdout[:300]}


def term(name, slug, desc, parent=0):
    r = api("POST", "tool_category", {"name": name, "slug": slug,
                                      "description": desc, "parent": parent})
    tid = r.get("id") or r.get("data", {}).get("term_id")
    if not tid:
        print(f"  !! term {name}: {str(r)[:140]}")
    return tid


# ------------------------------------------------------------- disciplines
print("Creating disciplines...")
AI = term("AI & Vibe Coding", "ai-vibe-coding",
          "Generative AI, AI design assistants, and prompt-to-app builders for creative work.")
EDU = term("Learning & Certification", "learning-certification",
           "Bootcamps, courses, and certifications for designers at every level.")
WEB = term("Web Builders & No-Code", "web-builders-no-code",
           "Visual site builders and no-code engines for shipping production websites.")
KITS = term("Design Systems & UI Kits", "design-systems-ui-kits",
            "Component libraries, premium UI kits, and design system tooling.")

SUBS = {
    "ai-image":   term("AI Image & Video", "ai-image-video", "", AI),
    "ai-code":    term("AI Coding & Prompt-to-App", "ai-coding-prompt-to-app", "", AI),
    "ai-design":  term("AI Design Assistants", "ai-design-assistants", "", AI),
    "edu-boot":   term("Bootcamps & Certifications", "bootcamps-certifications", "", EDU),
    "edu-course": term("Courses & Tutorials", "courses-tutorials", "", EDU),
    "web-visual": term("Visual Site Builders", "visual-site-builders", "", WEB),
    "web-nocode": term("No-Code App Builders", "no-code-app-builders", "", WEB),
    "kit-comp":   term("Component Libraries", "component-libraries", "", KITS),
    "kit-prem":   term("Premium UI Kits", "premium-ui-kits", "", KITS),
    "kit-sys":    term("Design System Tooling", "design-system-tooling", "", KITS),
}
print(f"  4 disciplines + {len([v for v in SUBS.values() if v])} subcategories")

# -------------------------------------------------------------------- tools
# name, url, price, model, subcat key, personas, summary, why, strengths, drawbacks
T = [
    # ---------- AI & Vibe Coding ----------
    ("Cursor", "https://cursor.com", "Free – $20/user/mo", "freemium", "ai-code",
     ["Product Designer", "Freelancer", "Agency"],
     "An AI-first code editor built on VS Code that can read your whole codebase and write multi-file changes from a prompt.",
     "Cursor is the tool that made 'vibe coding' mainstream. For designers who write some code, it removes the biggest blocker — you describe the change, it writes it across files.",
     ["Understands your entire codebase, not just open files", "Familiar VS Code interface and extensions", "Multi-file edits from one prompt"],
     ["Monthly cost adds up for casual use", "Still needs review — it can confidently write wrong code"]),
    ("Claude", "https://claude.ai", "Free – $20/mo", "freemium", "ai-code",
     ["Product Designer", "Graphic Designer", "Creative Director", "Freelancer"],
     "An AI assistant strong at long-form reasoning, writing, code, and working through design problems conversationally.",
     "Claude handles the long, messy thinking work — critiquing IA, drafting UX copy, writing code, and reasoning through tradeoffs with far more nuance than a search box.",
     ["Handles very long documents and codebases", "Strong at critique and structured reasoning", "Artifacts render working prototypes inline"],
     ["Usage limits on the free tier"]),
    ("v0", "https://v0.app", "Free – $20/mo", "freemium", "ai-code",
     ["Product Designer", "Freelancer", "Agency"],
     "Vercel's prompt-to-UI tool that generates React and Tailwind components you can paste straight into a project.",
     "v0 is the fastest way to get from an idea to real, production-shaped React code. For designers working with a Next.js team, output lands in the stack they already use.",
     ["Outputs idiomatic React + Tailwind", "Iterate on generated UI conversationally", "Deploys to Vercel in one click"],
     ["Opinionated toward the Vercel/Next.js stack"]),
    ("Lovable", "https://lovable.dev", "Free – $25/mo", "freemium", "ai-code",
     ["Product Designer", "Freelancer", "Maker"],
     "Chat-based app builder that turns a plain-language description into a working full-stack web app with a database.",
     "Lovable goes further than UI generation — it wires up the backend too. It is the closest thing to describing a product and getting something you can actually ship.",
     ["Full-stack output including database", "No local setup required", "Connects to Supabase and GitHub"],
     ["Complex apps still need a developer to finish", "Credits get used quickly on iteration"]),
    ("Bolt", "https://bolt.new", "Free – $20/mo", "freemium", "ai-code",
     ["Product Designer", "Freelancer", "Maker"],
     "In-browser AI development environment that scaffolds, runs, and deploys full applications from a prompt.",
     "Bolt runs a real dev environment in the browser, so you can prompt, see it run, and fix it in one place without ever installing anything.",
     ["Full dev environment in the browser", "Instant preview and deploy", "Supports many frameworks"],
     ["Token limits can bite on larger projects"]),
    ("GitHub Copilot", "https://github.com/features/copilot", "Free – $19/user/mo", "freemium", "ai-code",
     ["Product Designer", "Freelancer", "Enterprise"],
     "AI pair programmer that autocompletes code inline across virtually every editor and language.",
     "Copilot is the least disruptive way to add AI to an existing workflow — it lives inside the editor you already use and speeds up the boring parts.",
     ["Works in nearly every major editor", "Strong inline autocomplete", "Enterprise plans with policy controls"],
     ["Less capable at whole-project reasoning than Cursor"]),
    ("Midjourney", "https://www.midjourney.com", "$10 – $120/mo", "subscription", "ai-image",
     ["Graphic Designer", "Creative Director", "Freelancer", "Agency"],
     "Generative image model known for the strongest aesthetic quality in AI art and concept imagery.",
     "For mood boards, concept exploration, and art direction, Midjourney still produces the most striking images of any generator. Style consistency tools make it usable for real brand work.",
     ["Best-in-class aesthetic quality", "Style reference keeps output on-brand", "Huge prompt community"],
     ["No free tier", "Discord-first workflow is unusual"]),
    ("Adobe Firefly", "https://www.adobe.com/products/firefly", "Included with Creative Cloud", "subscription", "ai-image",
     ["Graphic Designer", "Product Designer", "Agency"],
     "Adobe's generative AI built directly into Photoshop, Illustrator, and Express, trained on licensed content.",
     "Firefly's advantage is commercial safety and integration. It is trained on licensed material and lives inside the Adobe tools your team already runs.",
     ["Commercially safe training data", "Built into Photoshop and Illustrator", "Generative fill and expand are genuinely useful"],
     ["Raw image quality trails Midjourney"]),
    ("Runway", "https://runwayml.com", "Free – $95/mo", "freemium", "ai-image",
     ["Graphic Designer", "Creative Director", "Agency"],
     "AI video generation and editing suite covering text-to-video, video-to-video, and advanced masking.",
     "Runway brought AI video to a place where it is genuinely usable for motion work and pitch films. The editing tools around the generation are what set it apart.",
     ["Leading text-to-video quality", "Real editing tools, not just generation", "Fast iteration on shots"],
     ["Credits are consumed quickly", "Long-form consistency is still hard"]),
    ("Krea", "https://www.krea.ai", "Free – $60/mo", "freemium", "ai-image",
     ["Graphic Designer", "Product Designer", "Freelancer"],
     "Real-time AI image and video generation with live canvas editing and upscaling.",
     "Krea's real-time canvas changes how AI image work feels — you sketch and the render updates live, which is far closer to designing than prompting.",
     ["Real-time generation as you draw", "Excellent upscaling and enhancement", "Combines many models in one interface"],
     ["Real-time features need a paid plan for heavy use"]),
    ("Recraft", "https://www.recraft.ai", "Free – $48/mo", "freemium", "ai-image",
     ["Graphic Designer", "Freelancer", "Agency"],
     "AI generator built for designers, producing true vector output, icon sets, and brand-consistent styles.",
     "Recraft is the only major generator that outputs real editable vectors. For logo exploration and icon sets, that makes it far more practical than raster-only tools.",
     ["Generates editable SVG vectors", "Custom brand style training", "Strong icon and illustration sets"],
     ["Smaller community than Midjourney"]),
    ("Uizard", "https://uizard.io", "Free – $49/user/mo", "freemium", "ai-design",
     ["Product Designer", "Freelancer", "Student"],
     "AI design tool that turns text prompts, screenshots, or hand sketches into editable UI mockups.",
     "Uizard's sketch-to-mockup path is genuinely novel — photograph a whiteboard and get an editable wireframe, which is a real time-saver in early discovery.",
     ["Converts hand sketches to editable UI", "Very low learning curve", "Good for rapid concept validation"],
     ["Output needs refinement in Figma for production"]),
    ("Galileo AI", "https://www.usegalileo.ai", "Paid", "subscription", "ai-design",
     ["Product Designer", "Agency"],
     "Prompt-to-UI tool that generates high-fidelity, editable interface designs delivered into Figma.",
     "Galileo produces genuinely high-fidelity starting points rather than rough wireframes, and hands them back as editable Figma files instead of flat images.",
     ["High-fidelity output from a short prompt", "Exports as editable Figma layers"],
     ["Limited free access", "Best for common UI patterns"]),
    ("Magic Patterns", "https://www.magicpatterns.com", "Free – $30/mo", "freemium", "ai-design",
     ["Product Designer", "Agency", "Freelancer"],
     "AI product design tool that generates interactive React prototypes teams can test and iterate on.",
     "Magic Patterns sits between design and code — the output is a working React prototype, so what you test is much closer to the real thing.",
     ["Generates interactive React prototypes", "Built for product teams", "Iterate conversationally"],
     ["Newer product with a smaller ecosystem"]),

    # ---------- Learning & Certification ----------
    ("Interaction Design Foundation", "https://www.interaction-design.org", "$16 – $22/mo", "subscription", "edu-boot",
     ["Student", "Product Designer", "Freelancer", "Creative Director"],
     "The largest online UX design school, offering industry-recognised course certificates for a flat membership.",
     "IxDF gives you the entire course library for one membership rather than per-course pricing, and the certificates carry real weight with hiring managers. Best value in UX education.",
     ["All courses included in one membership", "Industry-recognised certificates", "Courses authored by working practitioners"],
     ["Self-paced format needs discipline", "Less hands-on than a live bootcamp"]),
    ("Coursera", "https://www.coursera.org", "Free audit – $59/mo", "freemium", "edu-boot",
     ["Student", "Product Designer", "Freelancer"],
     "Course platform hosting professional certificates from Google, Adobe, Meta, and major universities.",
     "The Google UX Design Certificate on Coursera has become a genuine entry credential for junior roles, and you can audit most courses free before paying.",
     ["Recognised certificates from major brands", "Audit most courses for free", "University-backed credentials"],
     ["Quality varies between providers"]),
    ("Designlab", "https://designlab.com", "$399 – $7,749", "one-time", "edu-boot",
     ["Student", "Product Designer"],
     "UX/UI bootcamp pairing structured curriculum with one-to-one mentorship from working designers.",
     "The mentor model is what you are paying for. Weekly one-to-one feedback from a practising designer is the fastest way to build a portfolio that actually lands interviews.",
     ["One-to-one mentorship every week", "Strong portfolio outcomes", "Structured, deadline-driven curriculum"],
     ["Significant cost", "Demanding weekly time commitment"]),
    ("Uxcel", "https://uxcel.com", "Free – $17/mo", "freemium", "edu-course",
     ["Student", "Product Designer", "Freelancer"],
     "Interactive, gamified UX courses and skill assessments that benchmark you against other designers.",
     "Uxcel's bite-sized interactive format makes theory stick far better than video courses, and the skill tests give you a concrete benchmark to work against.",
     ["Interactive rather than passive video", "Skill assessments and benchmarking", "Works well in short daily sessions"],
     ["Less depth than a full bootcamp"]),
    ("CareerFoundry", "https://careerfoundry.com", "$7,900 – $8,500", "one-time", "edu-boot",
     ["Student", "Product Designer"],
     "Mentored UX design bootcamp that includes a job guarantee on its full career-change track.",
     "The job guarantee genuinely de-risks a career change — CareerFoundry refunds tuition if you do not find a role within six months of graduating.",
     ["Job guarantee on the career-change track", "Dual mentor and tutor support", "Fully remote and flexible"],
     ["High upfront cost", "Guarantee has strict eligibility conditions"]),
    ("Domestika", "https://www.domestika.org", "$10 – $60 per course", "one-time", "edu-course",
     ["Graphic Designer", "Student", "Freelancer"],
     "Creative course marketplace with a strong catalogue of illustration, branding, and craft courses.",
     "Domestika's illustration and craft catalogue is the best around, taught by genuinely notable practitioners, and courses go on sale constantly.",
     ["Outstanding illustration and craft courses", "Buy once, keep forever", "Frequent heavy discounts"],
     ["Less coverage of UX and product design"]),
    ("Skillshare", "https://www.skillshare.com", "$14 – $32/mo", "subscription", "edu-course",
     ["Graphic Designer", "Student", "Freelancer"],
     "Subscription learning platform with thousands of creative classes taught by working professionals.",
     "Skillshare is best for breadth — a flat subscription across thousands of creative classes makes it cheap to explore a new discipline before committing.",
     ["Unlimited access on one subscription", "Strong creative and craft catalogue", "Project-based learning"],
     ["Class quality is inconsistent", "Weaker on technical UX subjects"]),
    ("Udemy", "https://www.udemy.com", "$12 – $200 per course", "one-time", "edu-course",
     ["Student", "Freelancer", "Product Designer"],
     "Enormous course marketplace where you buy individual courses and keep lifetime access.",
     "Udemy's catalogue breadth is unmatched, and with its near-permanent sales most courses cost less than lunch. Best for learning one specific tool quickly.",
     ["Massive catalogue", "Lifetime access to purchases", "Very frequent deep discounts"],
     ["Highly variable quality — check reviews", "No recognised certification"]),
    ("Masterclass", "https://www.masterclass.com", "$10 – $20/mo", "subscription", "edu-course",
     ["Creative Director", "Graphic Designer", "Student"],
     "Beautifully produced courses taught by world-leading practitioners across creative disciplines.",
     "Masterclass is inspiration rather than instruction. For creative directors, hearing how leading practitioners think is worth more than another tool tutorial.",
     ["Exceptional production quality", "Genuinely world-class instructors", "Great for creative thinking"],
     ["Light on practical, hands-on skills"]),

    # ---------- Web Builders & No-Code ----------
    ("WebStudio", "https://webstudio.is", "Free – $20/mo", "freemium", "web-visual",
     ["Product Designer", "Freelancer", "Agency"],
     "Open-source visual builder that produces clean, standards-based sites with no vendor lock-in.",
     "WebStudio is the open-source answer to Webflow. You get visual building without being locked into one host, and you can self-host the output.",
     ["Open source with no lock-in", "Self-hosting supported", "Generous free tier"],
     ["Smaller ecosystem and template library than Webflow"]),
    ("Squarespace", "https://www.squarespace.com", "$16 – $52/mo", "subscription", "web-visual",
     ["Graphic Designer", "Freelancer", "Creative Director"],
     "All-in-one website builder with polished templates, hosting, commerce, and domains included.",
     "For portfolio and small-business sites where design time is the real cost, Squarespace's templates are good enough out of the box to skip custom work entirely.",
     ["Genuinely well-designed templates", "Everything included in one subscription", "Almost no learning curve"],
     ["Limited layout control versus Webflow", "Template switching is disruptive"]),
    ("Wix Studio", "https://www.wix.com/studio", "Free – $59/mo", "freemium", "web-visual",
     ["Freelancer", "Agency", "Graphic Designer"],
     "Wix's agency-focused builder with responsive CSS grid, a client dashboard, and reusable design systems.",
     "Wix Studio is a serious rebuild aimed at professionals — real responsive control and client handoff tools, rather than the consumer product Wix is known for.",
     ["Proper responsive grid control", "Built for agency client handoff", "Reusable design system components"],
     ["Wix's consumer reputation lingers", "Still some platform lock-in"]),
    ("Ghost", "https://ghost.org", "Free self-hosted – $25/mo", "freemium", "web-visual",
     ["Creative Director", "Freelancer"],
     "Open-source publishing platform with native newsletters, memberships, and paid subscriptions.",
     "If the plan is publishing plus a paid newsletter, Ghost does it natively without stitching together plugins. Open source, so self-hosting is always an option.",
     ["Newsletters and memberships built in", "Open source and self-hostable", "Very fast by default"],
     ["Narrower than a general site builder"]),
    ("Framer", "https://framer.com", "Free – $30/site/mo", "freemium", "web-visual",
     ["Product Designer", "Freelancer", "Agency"],
     "Design tool and website publisher in one, with best-in-class animation and instant publishing.",
     "Framer collapsed design and publishing into a single tool. For marketing sites where motion matters, nothing else gets you from blank canvas to live site this fast.",
     ["Design and publish in one tool", "Outstanding animation controls", "Fast, well-optimised output"],
     ["Less suited to large content-heavy sites", "Per-site pricing adds up"]),
    ("Webflow", "https://webflow.com", "Free – $49/site/mo", "freemium", "web-visual",
     ["Product Designer", "Freelancer", "Agency"],
     "Professional visual builder giving full CSS control, a real CMS, and production-grade hosting.",
     "Webflow remains the ceiling for visual web design — genuine CSS control with no code, plus a CMS solid enough for real client work. The industry standard for design-led agencies.",
     ["Complete CSS-level control", "Powerful, flexible CMS", "Huge template and community ecosystem"],
     ["Steep learning curve", "Costs escalate across many client sites"]),
    ("Bubble", "https://bubble.io", "Free – $349/mo", "freemium", "web-nocode",
     ["Product Designer", "Maker", "Freelancer"],
     "No-code platform for building genuinely complex web applications with databases and workflows.",
     "Bubble is the most capable no-code platform for real applications — logic, database, and auth included. Founders ship funded products on it.",
     ["Builds genuinely complex applications", "Full database and workflow logic", "Large plugin marketplace"],
     ["Steep learning curve", "Costs rise sharply with usage"]),
    ("Softr", "https://www.softr.io", "Free – $269/mo", "freemium", "web-nocode",
     ["Product Designer", "Freelancer", "Maker"],
     "Builds client portals, internal tools, and directories on top of Airtable or Google Sheets.",
     "If your data already lives in Airtable, Softr turns it into a real portal or directory in an afternoon. The fastest path from spreadsheet to product.",
     ["Turns Airtable into a working app fast", "Strong client-portal templates", "Built-in user authentication"],
     ["Tied to your underlying data source"]),
    ("Carrd", "https://carrd.co", "Free – $49/yr", "freemium", "web-nocode",
     ["Freelancer", "Student", "Maker"],
     "Dead-simple builder for one-page sites, landing pages, and personal profiles.",
     "Carrd does one thing perfectly. At $19 a year for the paid tier it is the cheapest respectable way to put a landing page or portfolio online.",
     ["Extremely cheap", "Genuinely simple", "Fast, lightweight pages"],
     ["Single-page sites only"]),

    # ---------- Design Systems & UI Kits ----------
    ("Untitled UI", "https://www.untitledui.com", "Free – $349 one-time", "freemium", "kit-prem",
     ["Product Designer", "Freelancer", "Agency"],
     "The largest Figma UI kit and design system, with thousands of components and a React version.",
     "Untitled UI is the most complete Figma kit available. For agencies starting client projects, it removes weeks of component building for a one-time cost.",
     ["Enormous component coverage", "One-time purchase, no subscription", "React version available"],
     ["Large file can be slow on older machines", "Its look is now widely recognisable"]),
    ("Tailwind UI", "https://tailwindcss.com/plus", "$299 one-time", "one-time", "kit-prem",
     ["Product Designer", "Freelancer", "Agency"],
     "Official component library from the Tailwind CSS team, with React, Vue, and HTML versions.",
     "Built by the people who made Tailwind, so the code is exemplary. If your team ships Tailwind, this pays for itself on the first project.",
     ["Written by the Tailwind team", "React, Vue, and plain HTML included", "Lifetime access, no subscription"],
     ["Only useful if you use Tailwind"]),
    ("shadcn/ui", "https://ui.shadcn.com", "Free", "free", "kit-comp",
     ["Product Designer", "Freelancer", "Agency"],
     "Copy-paste React components built on Radix and Tailwind that you own outright once added.",
     "shadcn/ui changed how component libraries work — you copy the code into your project rather than installing a dependency, so you can modify anything without fighting the library.",
     ["You own and can edit every component", "Accessible via Radix primitives", "No dependency lock-in"],
     ["You maintain your own updates", "React and Tailwind only"]),
    ("Radix UI", "https://www.radix-ui.com", "Free", "free", "kit-comp",
     ["Product Designer", "Freelancer"],
     "Unstyled, fully accessible React primitives for building your own component library.",
     "Radix solves the genuinely hard part — keyboard handling, focus management, and ARIA — while leaving all visual decisions to you.",
     ["Accessibility handled properly", "Completely unstyled and flexible", "Excellent documentation"],
     ["No styling means more work upfront"]),
    ("Material UI", "https://mui.com", "Free – $180/dev/yr", "freemium", "kit-comp",
     ["Product Designer", "Enterprise", "Agency"],
     "The most widely used React component library, implementing Google's Material Design.",
     "MUI is the safest choice for enterprise React work — enormous component coverage, mature accessibility, and a very large hiring pool who already know it.",
     ["Huge component coverage", "Mature and battle-tested", "Strong Figma kit alongside it"],
     ["Material look is hard to fully escape", "Bundle size can be heavy"]),
    ("Relume", "https://www.relume.io", "Free – $48/mo", "freemium", "kit-prem",
     ["Freelancer", "Agency", "Product Designer"],
     "Library of over 1,000 Webflow and Figma sections, plus an AI site-structure generator.",
     "Relume is how fast Webflow agencies actually work — generate a sitemap with AI, then assemble the site from pre-built sections in hours instead of weeks.",
     ["Over 1,000 ready Webflow sections", "AI sitemap and wireframe generation", "Figma and Webflow stay in sync"],
     ["Most valuable only if you use Webflow"]),
    ("SaaSFrame", "https://www.saasframe.io", "Free – $99/yr", "freemium", "kit-prem",
     ["Product Designer", "Freelancer", "Agency"],
     "Library of real SaaS UI screens, landing pages, and email flows for reference and reuse.",
     "SaaSFrame is a reference library of what shipping products actually look like — far more useful than dribbble shots when designing real onboarding or billing flows.",
     ["Real product screens, not concepts", "Covers onboarding, billing, and emails", "Searchable by pattern"],
     ["Reference-first — not a drop-in component kit"]),
    ("Storybook", "https://storybook.js.org", "Free", "free", "kit-sys",
     ["Product Designer", "Agency", "Enterprise"],
     "Open-source workshop for building, documenting, and testing UI components in isolation.",
     "Storybook is the single source of truth where design and engineering actually meet. Components are documented, testable, and visible outside the app.",
     ["Free and open source", "Works with every major framework", "Visual and accessibility testing add-ons"],
     ["Requires developer setup and upkeep"]),
    ("Supernova", "https://www.supernova.io", "$99 – $499/mo", "subscription", "kit-sys",
     ["Product Designer", "Enterprise", "Agency"],
     "Design system platform that syncs Figma tokens and components into production code and docs.",
     "Supernova is the most complete answer to design-system drift — tokens flow from Figma to code automatically, so design and production stay aligned.",
     ["Automated design-to-code token pipeline", "Multi-platform token export", "Living documentation"],
     ["Enterprise pricing", "Overkill for small teams"]),
    ("Zeroheight", "https://zeroheight.com", "$149 – $749/mo", "subscription", "kit-sys",
     ["Product Designer", "Agency", "Enterprise"],
     "Documentation platform that turns Figma libraries into a living, always-current design system site.",
     "Zeroheight removes the documentation tax. Components sync from Figma automatically, so docs stop going stale the week after you write them.",
     ["Documentation stays in sync with Figma", "Accessible to non-designers", "Good governance and versioning"],
     ["Documentation only — no code generation"]),
]

print(f"\nCreating {len(T)} tools...")
made = 0
for name, url, price, model, sub, personas, summary, why, strengths, drawbacks in T:
    parent = {"ai-image": AI, "ai-code": AI, "ai-design": AI,
              "edu-boot": EDU, "edu-course": EDU,
              "web-visual": WEB, "web-nocode": WEB,
              "kit-comp": KITS, "kit-prem": KITS, "kit-sys": KITS}[sub]
    cats = [c for c in (parent, SUBS.get(sub)) if c]
    r = api("POST", "tools", {
        "title": name, "status": "publish", "content": "",
        "excerpt": why[:200],
        "tool_category": cats,
        "tool_persona": [P[p] for p in personas if p in P],
        "meta": {
            "tool_price": price, "tool_pricing_model": model, "tool_url": url,
            "tool_summary": summary, "tool_why": why,
            "tool_strengths": "\n".join(strengths),
            "tool_drawbacks": "\n".join(drawbacks),
            "tool_affiliate_url": "", "tool_discount_code": "", "tool_platforms": "",
        },
    })
    if r.get("id"):
        made += 1
    else:
        print(f"  !! {name}: {str(r)[:160]}")
print(f"Created {made}/{len(T)}")
