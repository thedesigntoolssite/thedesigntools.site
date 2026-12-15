# Journey v2 — per-phase diff stats

## fe6a8a1 Journey v2 phase 1: linkage, receipt, timing, signed prefill, corrections
```
 ai/submit.md                              |    8 +-
 docs/journey/BASELINE.txt                 |   24 +
 docs/journey/BLOCKERS.md                  |    5 +
 docs/journey/COPY.md                      |  114 +
 docs/journey/DECISIONS.md                 |   17 +
 docs/journey/PROGRESS.md                  |   30 +
 docs/journey/TEST-MATRIX.md               |   16 +
 scripts-wp/snippet_agent_files.php        |    9 +-
 scripts-wp/snippet_bug_reports.php        | 1077 ++++++
 scripts-wp/snippet_instant_approval.php   | 1325 ++++++++
 scripts-wp/snippet_journey_core.php       |  335 ++
 scripts-wp/snippet_tool_compare.php       |  519 +++
 scripts-wp/snippet_tool_rendering_329.php | 5081 +++++++++++++++++++++++++++++
 scripts-wp/snippet_tool_suggestions.php   | 1425 ++++++++
 scripts-wp/test_phase1_linkage.php        |  238 ++
 scripts-wp/test_tool_suggestions.php      |  237 ++
 16 files changed, 10455 insertions(+), 5 deletions(-)
```

## edbc82c Journey v2 phases 2-3: three-step form, preview, fit check, status tracker
```
 docs/journey/PHASE2.md                    |  50 +++
 docs/journey/PHASE3.md                    |  18 ++
 docs/journey/PROGRESS.md                  |  14 +-
 scripts-wp/snippet_instant_approval.php   | 105 +++++-
 scripts-wp/snippet_journey_core.php       | 122 +++++++
 scripts-wp/snippet_journey_preview.php    |  93 ++++++
 scripts-wp/snippet_site_links.php         | 522 ++++++++++++++++++++++++++++--
 scripts-wp/snippet_tool_rendering_329.php | 181 +++++++++++
 scripts-wp/snippet_tool_suggestions.php   |  12 +
 scripts-wp/test_phase2_form.php           |  91 ++++++
 scripts-wp/test_phase3_fit.php            | 100 ++++++
 scripts-wp/update_submit_tool_page.py     | 192 +++++++++++
 12 files changed, 1464 insertions(+), 36 deletions(-)
```

## f2856ca Journey v2: i18n integration, deploy kit and test matrix
```
 deploy/DEPLOY.md                             |   75 ++
 deploy/patches/329.patch                     |  299 ++++++
 deploy/patches/392.patch                     |  104 ++
 deploy/patches/395.patch                     |   62 ++
 deploy/patches/414.patch                     |  251 +++++
 deploy/patches/537.patch                     |   30 +
 deploy/patches/568.patch                     | 1462 ++++++++++++++++++++++++++
 deploy/patches/NEW-i18n.patch                |  243 +++++
 deploy/patches/NEW-journey_core.patch        |  466 ++++++++
 deploy/patches/NEW-journey_preview.patch     |  102 ++
 deploy/patches/agent-docs.patch              |   56 +
 deploy/patches/update_submit_tool_page.patch |  201 ++++
 deploy/post_deploy_smoke.py                  |   71 ++
 docs/journey/PHASE5.md                       |  104 ++
 docs/journey/TEST-MATRIX.md                  |   29 +-
 docs/translations/tdt-strings-en.csv         |  127 +++
 scripts-wp/snippet_i18n.php                  |  234 +++++
 scripts-wp/snippet_instant_approval.php      |    6 +
 scripts-wp/snippet_tool_suggestions.php      |   30 +-
 scripts-wp/test_i18n.php                     |  147 +++
 20 files changed, 4082 insertions(+), 17 deletions(-)
```

## 6585312 Journey v2 phase 4: TDT Admin Pipeline screen and security tests
```
 docs/journey/PHASE4.md                             |  111 ++
 docs/journey/POLICY-GAP.md                         |   39 +
 scripts-wp/snippet_dashboard.php                   | 1962 ++++++++++++++++++++
 scripts-wp/test_pipeline_security.php              |  376 ++++
 wordpress-plugins/tdt-admin/assets/admin-shell.css |   32 +
 wordpress-plugins/tdt-admin/assets/app.css         |    1 +
 wordpress-plugins/tdt-admin/assets/app.js          |   54 +
 wordpress-plugins/tdt-admin/build.mjs              |   27 +
 .../tdt-admin/includes/class-tdta-home.php         |  206 ++
 .../tdt-admin/includes/class-tdta-menu.php         |  284 +++
 .../tdt-admin/includes/class-tdta-pipeline.php     |  780 ++++++++
 .../tdt-admin/includes/class-tdta-rest.php         |  450 +++++
 wordpress-plugins/tdt-admin/package.json           |    1 +
 wordpress-plugins/tdt-admin/src/api.js             |   54 +
 wordpress-plugins/tdt-admin/src/app.css            |  312 ++++
 wordpress-plugins/tdt-admin/src/app.jsx            |  444 +++++
 wordpress-plugins/tdt-admin/src/components.jsx     |  137 ++
 wordpress-plugins/tdt-admin/src/pipeline.jsx       |  503 +++++
 wordpress-plugins/tdt-admin/tdt-admin.php          |   94 +
 19 files changed, 5867 insertions(+)
```

