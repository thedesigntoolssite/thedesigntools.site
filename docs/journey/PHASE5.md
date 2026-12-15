# Journey v2 — Phase 5 (i18n layer) report

Branch: `feature/journey-v2`. Work was **local only**: no deploy, no HTTP
requests to production, no commit and no push. Nothing was staged.

## Files created (four, and only these)

1. `scripts-wp/snippet_i18n.php` — placeholder snippet `NEW-i18n`.
2. `docs/translations/tdt-strings-en.csv` — English source register.
3. `scripts-wp/test_i18n.php` — offline test (no WordPress).
4. `docs/journey/PHASE5.md` — this report.

## Files explicitly not edited

`scripts-wp/snippet_journey_core.php`, the repo copies of snippets 568
(`snippet_tool_suggestions.php`), 329 (`snippet_tool_rendering_329.php`) and
414 (`snippet_instant_approval.php`), `snippet_ui.php`, and every other
tracked or untracked file that was already present in the dirty working tree.
Those three snippets were only read, with grep/reads, to harvest strings.

## What the snippet provides

- Header documents load order: **after** `snippet_journey_core.php`, **before**
  snippets 568, 329 and 414. No leading `<?php` tag (repo convention), `ABSPATH`
  guard, no output/queries at load time; only an `init` hook is registered.
- `tdt_t( $key, $english_default, $context = '' )` — Polylang-backed via
  `pll_register_string()` / `pll_translate_string()` under the `tdt-journey`
  domain when both functions exist, plain English otherwise. Translations are
  cached per request by `language|context|key`. `tdt_te()` (`esc_html`) and
  `tdt_ta()` (`esc_attr`) are provided.
- `tdt_journey_lang_current()` (`pll_current_language('slug')` else `en`),
  `tdt_journey_lang_of( $post_id )` (`_tdt_sg_lang` then `_tdt_sub_lang`, else
  `en`) and `tdt_journey_lang_store( $post_id, $kind, $lang )` which writes the
  correct meta for `sg`/`suggestion`/`sub`/`submission`, refusing unknown kinds.
- Language normalisation maps `es_ES`, `pt-BR`, `zh_CN`, `en_GB`, casing etc.
  to a published locale; anything else becomes `en`.
- `tdt_journey_email_copy( $key, $lang )` — guarded by `function_exists`, so it
  works even when core is not loaded (returns `''` in that case). With
  `i18n_emails` **OFF** it returns `tdt_journey_copy_line( $key )` unchanged,
  i.e. English, whatever the stored language. With the flag ON, `en` and every
  published locale other than `es` return the English source; `es` uses the
  small hand-written dictionary in the file; missing keys fall back to English.
- `tdt_journey_lang_param()` returns a sanitised locale slug only (no token is
  ever placed in HTML/JS).
- `tdt_journey_published_locales()` lists all eight published locales
  (`en, es, de, fr, pt, ja, zh, ta`). This is a **data list**, not machine
  translation and not a promise of translated copy. Only `en` (source) and
  `es` (human-reviewed dictionary) are prioritised.

## What was deliberately not done

- No machine translation, no LLM/API call and no runtime translation service.
  The Spanish strings are hand-written in the file.
- No legal/terms text changed: consent text, terms version, refund wording,
  $1.99 constants, Stripe signature/amount/currency/mode/metadata checks and
  pay token were left alone. The Spanish dictionary contains only Journey v2
  copy keys and omits legal/terms text.
- No tool-page rendering changed, so tool pages stay language-neutral.
- No call sites were migrated: because editing other files was forbidden,
  snippets 568/329/414 still render their original English strings. The CSV is
  the string-migration manifest for a later change; `tdt_t()` is the API those
  call sites will use.
- Free-form admin notices, API-only field hints, payment/webhook diagnostics
  and the frozen consent/terms paragraphs were not catalogued in the CSV: they
  are not form labels, validation or success strings.
- Locale-specific CSVs were not created; only the requested `-en.csv` exists.

## CSV notes

- 126 data rows + header; columns `key,context,english,status`.
- Every row is `status=source` because this is the English source register.
  Per the status policy, translations for `es` and the other published
  locales are tracked as `needs translation` in their locale registers (not
  created here, since only the English file was requested).
- Newlines inside multi-line email copy are written as the literal two
  characters `\n`, so the file stays one physical line per string.
- Placeholders `{tool} {ref} {email} {link} {reason} {change}` are preserved
  verbatim; translators must not translate them.
- Coverage: all 21 copy keys from `docs/journey/COPY.md` / `tdt_journey_copy()`,
  the four rejection reasons and eight eligibility lines from core, plus form
  labels, hints/placeholders, validation messages and success/error strings
  identified by grep in snippets 568, 329 and 414.
- Caveat: the Spanish `receipt_body` mirrors the current five-day decision
  promise; if `TDT_JOURNEY_DECISION_DAYS` changes, the dictionary line must be
  updated by a human alongside it.

## Verification (exact commands and results)

```
$ printf '<?php\n' | cat - scripts-wp/snippet_i18n.php > /tmp/i18nlint.php && php -l /tmp/i18nlint.php
No syntax errors detected in /tmp/i18nlint.php

$ php scripts-wp/test_i18n.php
... 49 PASS assertions, no FAIL ...
ALL PASS
```

The offline test exercises: English fallback with no Polylang functions
present (stubs are installed only in phase 2), escaping helpers, one-time
`init` registration under `tdt-journey`, translation lookup plus per-request
cache, current language and JS `lang` param sanitisation, all eight published
locales plus locale variants/unknown values, storage on `_tdt_sg_lang` and
`_tdt_sub_lang`, email copy for `en`/`es`/other locales with placeholders
preserved, and flag OFF returning English even when `es` is stored.
