=== MCP Abilities - Block Editor ===
Contributors: basicus
Tags: mcp, gutenberg, block-editor, blocks, automation
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.20.39
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress block-editor abilities for MCP. Parse, validate, inspect, generate, and update Gutenberg content safely.

== Description ==

This plugin adds Gutenberg-focused MCP abilities so block content can be handled as structured data instead of brittle raw markup.

The public surface covers four complete jobs:

* Inspect the active theme, block styles, registered blocks, categories, patterns, synced patterns, and reusable authoring guidance before creating content.
* Generate sections, query sections, and landing pages, then validate structure, design, copy, links, media use, and rendered context before saving.
* Read and manage block-theme templates, template parts, navigation entities, synced patterns, and their usage relationships.
* Parse, serialize, transform, lock, insert, duplicate, move, bind, text-edit, normalize, and save nested Gutenberg block trees.

Write operations use normal WordPress object permissions. Post and page writes also pass through the shared content-write policy before WordPress stores the block document. Site Editor writes require the WordPress capability for editing theme options.

Page and post saves, including native editor saves and autosave revisions, require validation with the installed Gutenberg JavaScript block definitions. Invalid or unknown blocks and unavailable validation block the save. The bundled local runtime requires PHP CLI, Node.js 22 or newer, and Chrome with its sandbox enabled. WordPress calls it through the native HTTP API on the same server.

Included abilities:

- `gutenberg/get-theme-context`
- `gutenberg/get-style-guide`
- `gutenberg/get-style-book`
- `gutenberg/get-site-editor-summary`
- `gutenberg/get-site-editor-references`
- `gutenberg/list-available-blocks`
- `gutenberg/get-block-categories`
- `gutenberg/get-block-details`
- `gutenberg/get-block-style-variations`
- `gutenberg/list-patterns`
- `gutenberg/get-pattern`
- `gutenberg/list-synced-patterns`
- `gutenberg/get-synced-pattern`
- `gutenberg/block-guidance`
- `gutenberg/get-page-recipes`
- `gutenberg/get-section-recipes`
- `gutenberg/get-query-section-recipes`
- `gutenberg/generate-landing-page`
- `gutenberg/generate-section`
- `gutenberg/generate-query-section`
- `gutenberg/validate-content`
- `gutenberg/audit-content`
- `gutenberg/evaluate-design`
- `gutenberg/suggest-design-fixes`
- `gutenberg/evaluate-copy`
- `gutenberg/suggest-copy-fixes`
- `gutenberg/analyze-content`
- `gutenberg/evaluate-render-context`
- `gutenberg/parse-content`
- `gutenberg/serialize-blocks`
- `gutenberg/get-post-blocks`
- `gutenberg/list-templates`
- `gutenberg/get-template`
- `gutenberg/create-template`
- `gutenberg/update-template`
- `gutenberg/list-template-parts`
- `gutenberg/get-template-part`
- `gutenberg/create-template-part`
- `gutenberg/update-template-part`
- `gutenberg/list-navigations`
- `gutenberg/get-navigation`
- `gutenberg/create-navigation`
- `gutenberg/update-navigation`
- `gutenberg/find-navigation-usage`
- `gutenberg/find-template-part-usage`
- `gutenberg/find-synced-pattern-usage`
- `gutenberg/create-page-from-blocks`
- `gutenberg/create-synced-pattern`
- `gutenberg/update-synced-pattern`
- `gutenberg/extract-synced-pattern`
- `gutenberg/insert-synced-pattern-into-post`
- `gutenberg/create-page-from-pattern`
- `gutenberg/create-landing-page`
- `gutenberg/insert-pattern-into-post`
- `gutenberg/transform-blocks`
- `gutenberg/mutate-block-tree`
- `gutenberg/set-block-lock`
- `gutenberg/set-allowed-blocks`
- `gutenberg/set-template-lock`
- `gutenberg/insert-inner-block`
- `gutenberg/duplicate-block`
- `gutenberg/move-block`
- `gutenberg/replace-block-text`
- `gutenberg/get-block-bindings`
- `gutenberg/set-block-bindings`
- `gutenberg/normalize-heading-levels`
- `gutenberg/update-post-blocks`

This is useful when an MCP client needs to:

- inspect the site block/theme/style context before authoring
- inspect block metadata, categories, templates, and template parts
- inspect site-editor navigation entities and theme/site-editor summary data
- inspect template, template-part, and navigation reference relationships
- inspect synced-pattern (`core/block`) reference relationships before editing reusable content
- find reverse usage for template parts before editing shared site-editor pieces
- inspect block style variations and style-relevant theme support
- discover and reuse registered patterns and synced patterns
- choose the right Gutenberg block for a content scenario
- generate reusable sections like hero, FAQ, CTA, testimonial, stats rows, pricing, team, timeline, gallery, contact-map, and dynamic query-loop layouts
- generate a structured landing page from business inputs
- validate round-trip safety, page structure, outline, link/media usage, Gutenberg-specific QA issues, copy quality, static-block mutation risks, and layout-risk styles before saving
- evaluate rendered page chrome around Gutenberg content for wrapper-induced layout issues plus overlap and scroll-risk smells from embedded CSS and inline style attributes
- turn weak copy findings into block-level rewrite suggestions
- inspect Gutenberg content as nested blocks
- preserve block formatting and attributes
- create and update block templates, template parts, and synced patterns
- extract existing blocks into synced patterns and reinsert them as reusable `core/block` references
- create and update Gutenberg navigation entities (`wp_navigation`)
- apply structural block transforms without dropping into raw HTML edits
- mutate nested block trees by path and set lock / allowed-block / template-lock attributes
- duplicate, move, and text-edit blocks without dropping into raw HTML workflows
- inspect and set block bindings for Gutenberg's metadata-driven content wiring
- update a page without breaking block comment syntax
- round-trip edited blocks back into valid WordPress content
- combine with the main plugin's generic `content/*` and `media/*` abilities for non-Gutenberg-specific media flows

Common guidance built into the plugin:

- body copy -> `core/paragraph`
- headings -> `core/heading`
- steps or bullets -> `core/list`
- quotes or testimonials -> `core/quote`
- primary calls to action -> `core/buttons`
- image plus text -> `core/media-text`
- side-by-side comparisons -> `core/columns`
- grouped wrapped sections -> `core/group`
- hero/banner sections -> `core/cover`

Required components are documented with exact authoritative links in `DEPENDENCIES.md`.

Download the stable plugin ZIP from https://downloads.devenia.com/mcp-abilities-block-editor.zip.

== Installation ==

1. Use WordPress 6.9 or newer with the WordPress Abilities API.
2. Install and activate the WordPress MCP Adapter.
3. Install and activate this plugin.
4. Start the bundled runtime/server.mjs process with Node.js 22 or newer under an unprivileged account that can run PHP CLI and sandboxed Chrome. Pass the WordPress directory and local port 8766 as its arguments. Keep it running with the server process manager.
5. Discover the new `gutenberg/*` abilities through your MCP client.

== Changelog ==

= 0.20.39 =

* Validate final page and post content with the installed Gutenberg JavaScript block definitions before saving.
* Reject invalid or unknown blocks and stop saves when the local validator is unavailable.
* Prepare editor assets with the current writer in an isolated process.

= 0.20.36 =

* Preserve parent HTML and child slots during insertion, duplication, removal and moves.
* Resolve move destinations before source removal and reject moves into the source or its descendants.
* Update saved heading tags with heading attributes and report invalid nested headings.
* Supply the native group wrapper; wrap-in-group accepts layout attributes only. Use an editor-authored block or pattern for other styles.
* Reject mismatched child slots instead of discarding HTML.

= 0.20.35 =

* Remove unused media and design-analysis helpers.
* Detect FAQ schema from content and rendered HTML instead of a specific block provider.
* Use provider-neutral ability descriptions and validation examples.

= 0.20.34 =

* Ignore standard domain acronyms such as WPML, FINRA, EMDR, and YMYL in the shouty-copy check.

= 0.20.33 =

* Ignore the standard ERISA acronym in the shouty-copy check.

= 0.20.32 =

* Keep block and list-item boundaries in copy evaluation so separate fragments cannot become one false long sentence.

= 0.20.31 =
* Ignore standard technical acronyms such as HTTP and HTTPS in the shouty-copy check.

= 0.20.30 =
* Treat headings as sentence boundaries during copy evaluation so short headings are not counted as part of the following sentence.

= 0.20.29 =
* Preserve boundaries between adjacent block-level elements during copy evaluation so sentence-length checks do not report false positives.

= 0.20.28 =
* Avoid false positives for valid quoted HTML attributes while keeping the malformed translated-markup guard at the Gutenberg write boundary.

= 0.20.27 =
* Block malformed translated HTML at the canonical Gutenberg validity and write Interface before it can be persisted.

= 0.20.26 =
* Add a provider-neutral design-context filter for external stylesheets.
* Block static design acceptance when a section lead uses the same contained surface as repeated item siblings.

= 0.20.25 =
* Confirm compatibility metadata through WordPress 7.1.
* Recognize semantic headings, button-style links, and media from the saved HTML contract of any block provider.
* Mark static design evaluation as insufficient for visual approval and require a rendered browser review.
* Route new pages and every block-document mutation through the canonical neutral Content Write Gate.
* Preserve exact caller operation identity and support the shared full_rebuild write mode.
* Move provider-specific marker ownership to the owning integration.

= 0.20.24 =
* Adds neutral site-policy seams for block-document write preflight and protected design markers.
* Removes the site-specific editorial validator and ability; site policy belongs in the site's private adapter.

= 0.20.23 =
* Recognizes semantic headings from registered blocks during content validation and keeps static-markup mutation guidance in the structured guardrail field instead of emitting a page warning.

= 0.20.22 =
* Improved FAQ schema detection inside nested Gutenberg container layouts.

= 0.20.21 =
* Refined Gutenberg design evaluation for FAQ content and normal three-card support rows with moderate copy.

= 0.20.20 =
* Routes source-design update preflight through a registered site-policy filter so the site adapter owns its contract.

= 0.20.19 =
* Fixed `gutenberg/update-post-blocks` so registered source-design repairs are preflighted against proposed content before save.

= 0.20.18 =
* Added an early site-policy source-design adapter; superseded by the neutral public seams in 0.20.24.

= 0.20.17 =
* Added an early site-specific editorial validator; removed from the public plugin in 0.20.24.

= 0.20.16 =
* Fixed no-argument Gutenberg abilities so MCP adapters that send empty input as an empty PHP array can still call style-guide, pattern, and site-editor inspection tools.

= 0.20.15 =
* Lowered the minimum WordPress metadata back to 6.9 while keeping 7.0 as the tested version.
* Made generated landing pages and reusable sections theme-neutral by removing bakery-specific copy, hardcoded gradient identity, and block-level typography overrides.
* Added small generation helpers for buttons and lists so generated markup has better locality and is easier to audit.

= 0.20.14 =
* Improved: ability error responses now preserve WordPress error codes, issue lists, and structured error data instead of returning message-only failures.
* Improved: all ability output schemas now include the shared error fields used by Gutenberg write and generation gates.
* Hardened: site-editor template, template-part, and navigation write abilities now require `edit_theme_options` at the ability permission layer.

= 0.20.13 =
* Refactored the block-editor implementation into focused include modules for core block handling, catalogs/site editor data, content analysis, block mutations, generation, and ability registration. No MCP ability names changed.
* Added: write and generator gates now reject invalid Gutenberg block syntax before saving or returning generated content, with concrete issue details.
* Hardened: site-editor template and navigation writes now require the WordPress `edit_theme_options` capability.

= 0.20.12 =

* Fixed: `gutenberg/audit-content` no longer flags `core/buttons` wrapper blocks as missing links, avoiding false `button_without_link` warnings during valid button-group layouts.

= 0.20.11 =

* Improved: Gutenberg write paths now share one editor-safe save pipeline for content preparation, layout validation, design-markup protection, persistence, and response formatting.
* Improved: page, template, navigation, synced-pattern, and post block updates now use the same write safety checks.

= 0.20.10 =

* Fixed: MCP Gutenberg saves now normalize legacy `core/list` markup into current `core/list-item` inner blocks before writing content, preventing editor-invalid list blocks on WordPress 7.0.
* Fixed: MCP Gutenberg saves now repair `core/button` border-class mismatches and URL attributes that lost JSON unicode escaping during transport.
* Added: `gutenberg/validate-content` now reports editor-compatibility issues that PHP block round-trips can miss.

= 0.20.9 =

* Fixed: broad Gutenberg content replacement paths now block accidental removal of existing guarded design markup unless explicitly overridden.

= 0.20.8 =

* Fixed: zero-parameter ability schemas now avoid empty `properties` objects so MCP Adapter 0.4.x clients do not receive invalid `properties: []` JSON.

= 0.20.7 =

* Refined `support_module_cramp_risk` so clearly stacked/list-based proof groups are not treated like cramped horizontal strips.
* Added guidance for calmer vertical proof-list patterns when support copy is too substantial for equal-width strip modules.

= 0.20.6 =
* Tighten `alignfull_breakout_risk` so custom page-level width systems with multiple `alignfull` sections now fail unless the content explicitly neutralizes Gutenberg breakout margins.
* Expand block guidance so AI clients know to neutralize `alignfull` or switch to non-breakout full-width wrappers when a page introduces its own shell sizing.

= 0.20.4 =
* Add `faq_schema_missing_risk` so the design evaluator can fail visually real FAQ sections that still lack matching FAQ schema.
* Expand block guidance and design-fix suggestions so AI clients preserve a good FAQ layout and add matching `FAQPage` JSON-LD underneath it instead of flattening the design.

= 0.20.3 =
* Fix support-row cramp evaluation so distinct Gutenberg rows no longer collapse into one generic selector; process rows, proof strips, and other repeated support modules are now reported separately.

= 0.20.2 =
* Add `support_module_cramp_risk` so the design evaluator can fail process rows, proof strips, and benefit rows that still feel too narrow because too many text-bearing modules are packed into one horizontal lane.

= 0.20.1 =
* Parse width and max-width declarations inside CSS functions like `min(...)`, so shell measures such as `width:min(1100px, ...)` now count as real layout anchors during design evaluation.

= 0.20.0 =
* Teach design evaluation to recognize generic shell/container/wrapper selectors as real page-width anchors, so underused inner text lanes are compared against the actual usable shell width instead of slipping through as false passes.

= 0.19.9 =
* Added `fullwidth_section_seam_gap_risk` so `gutenberg/evaluate-design` can flag default flow-layout seams between adjacent full-width sections that should visually touch.
* Expanded guidance and design-fix suggestions so adjacent full-width sections either explicitly reset the seam or separate for a real visual reason.

= 0.19.8 =
* Added `followup_cluster_detachment_risk` so `gutenberg/evaluate-design` can flag proof rows or support clusters that drift too far below the CTA/copy cluster they belong to.
* Expanded block guidance and design-fix suggestions so AI clients keep follow-up proof visually attached to the selling moment instead of separating it with dead air.

= 0.19.7 =
* Expanded non-interactive proof guidance so visually prominent proof rows are expected to carry useful supporting lines instead of bare label chips.
* Expanded design-fix suggestions so fake-button issues can be resolved by converting empty tokens into short proof strips, not just by flattening the styling.

= 0.19.6 =
* Added `noninteractive_control_affordance_risk` so `gutenberg/evaluate-design` can flag inert labels or proof chips that are styled like clickable controls.
* Expanded block guidance and design-fix suggestions so AI clients keep non-clickable metadata visually quieter than real CTAs.

= 0.19.5 =
* Expanded `internal_measure_mismatch` so `gutenberg/evaluate-design` now catches nested Gutenberg container rows that quietly stay on a narrower usable measure inside a widened section, not just narrow text caps.
* Expanded design-fix guidance so AI clients are nudged to remove stacked width constraints such as default-sized `.wp-block-columns` rows inside a wider shell.

= 0.19.4 =
* Expanded block guidance and design-fix suggestions for editorial split layouts so AI clients are nudged to center visibly shorter support columns and use full-height structural dividers instead of short borders on nested text wrappers.

= 0.19.3 =
* Expanded `gutenberg/evaluate-design` with `internal_measure_mismatch` so widened sections can still be flagged when their inner quote or text measure stays artificially narrow.
* Added `subtle_tilt_ambiguity` so small decorative rotations that read like mistakes can be surfaced before publish.
* Added `repeated_object_treatment_inconsistency` so repeated sibling modules are flagged when matching objects receive different containment treatments.

= 0.19.1 =
* Made `evaluate-render-context` and other editable-post helpers work reliably from WP-CLI validation runs by binding to the first administrator when CLI is running without a current user.

= 0.19.0 =
* Added `spacing_rhythm_drift` so the design layer can flag pages whose top-level Gutenberg sections use too many unrelated spacer heights, paddings, or margins.
* Expanded block guidance with vertical-rhythm advice so AI clients are nudged toward a smaller spacing token set instead of improvising every section gap.

= 0.18.9 =
* Added `row_treatment_inconsistency` so the design layer can catch repeated rows where one sibling becomes a stray boxed/card-like module while the others stay open.
* Expanded block guidance with row-coherence advice so AI clients are told to keep repeated columns in one treatment family unless a spotlight item is clearly intentional.

= 0.18.8 =
* Tightened `card_monotony_risk` so the design layer can flag page-wide overuse of boxed section treatments, not just isolated card selectors.
* The design evaluator now looks at repeated boxed section families and component spread, which better catches the "everything became cards" failure mode common in AI-generated layouts.

= 0.17.0 =
- Expanded hard-fail layout guardrails to also block aggressive translate offsets and absolute/fixed overlay positioning patterns.

= 0.18.7 =
* Added `card_monotony_risk` so the design layer can flag when too many sections fall back to the same rounded-box/card treatment.

= 0.18.6 =
* Expanded the design layer to flag design-token sprawl when a page uses too many different border-radius or shadow treatments across its Gutenberg styling.

= 0.18.5 =
* Added `gutenberg/suggest-design-fixes` so design issues now come back with concrete remediation guidance instead of only scores and warnings.

= 0.18.4 =
* Expanded `gutenberg/evaluate-design` to flag weak button contrast and trailing bottom-gap styling on main content wrappers.
* Extended embedded CSS analysis so nearly invisible CTA treatments and stray bottom padding can be surfaced as design-coherence issues before publishing.

= 0.18.3 =
* Added `gutenberg/evaluate-design` so the plugin can score design coherence and flag repeated-row treatment mismatches, width-rhythm drift, and risky full-width breakout combinations.
* Added sibling-treatment CSS heuristics so rows where only some cards/columns receive accent styling can be identified before the page feels unfinished.

= 0.18.2 =
* Added width-system analysis so `gutenberg/validate-content` and `gutenberg/evaluate-render-context` can warn when embedded Gutenberg styling defines multiple conflicting fixed content measures across major sections.
* Added content-level `alignfull_breakout_risk` detection and now block writes when embedded Gutenberg styling mixes `alignfull` blocks with shell-level full-width CSS, a pattern that can produce sideways scrolling.
* Expanded block guidance with explicit advice for keeping one coherent interior content width across multi-section page builds.

= 0.18.1 =
* Added `alignfull_breakout_risk` detection to `gutenberg/evaluate-render-context` so the plugin can warn when `alignfull` Gutenberg blocks are combined with CSS that already forces the page shell to full width, a pattern that can produce sideways scrolling.

= 0.18.0 =
- Added dynamic query-section recipes and generation for `core/query`-based post grids, compact lists, and magazine-style content feeds.

= 0.16.0 =
- Added hard-fail write guardrails for high-confidence layout-risk styles so unsafe content is blocked before save.
- Extended `validate-content` to report layout-risk styles found in content.

= 0.15.0 =
- Expanded render-context evaluation to scan inline `style` attributes inside rendered content, not just embedded `<style>` blocks.
- Kept the layout-risk checks focused on overlap, overflow, scroll-region, and large offset smells.

= 0.14.0 =
- Extended rendered-page context evaluation so it recognizes `.page-content` shells like Hello Elementor.
- Added embedded CSS layout-risk checks for negative-margin overlap, explicit scroll regions, and viewport-width overflow smells.

= 0.13.0 =
- Added rendered-page context evaluation so wrapper-level layout issues around Gutenberg content can be detected from the live page.

= 0.12.0 =
- Added a static-block render-risk guard so unsafe attr-only mutations fail fast unless explicitly overridden.
- Extended validation output with mutation guardrails for static versus dynamic blocks.

= 0.1.0 =
- Initial release.
- Added Gutenberg block guidance, parse, serialize, post read, and post update abilities.

= 0.2.0 =
- Added theme style-guide discovery for palette, typography, spacing, and global styles.
- Added block/theme context discovery and pattern listing.
- Added page recipes and landing-page generation helpers.
- Added content validation and page creation abilities.

= 0.3.0 =
- Added block categories and single-block metadata inspection.
- Added pattern retrieval, page creation from patterns, and pattern insertion into posts.
- Added reusable section recipes and section generation helpers.
- Added deeper content analysis with outline, block usage, links, and media references.
- Added block-template and template-part inspection abilities.
- Added media library listing and featured-image assignment.
- Hardened slug-safe page creation and nested-block validation.

= 0.4.0 =
- Added synced pattern (`wp_block`) listing, retrieval, creation, and updating.
- Added writable `wp_template` and `wp_template_part` abilities.
- Added Gutenberg-specific audit checks for heading structure, empty buttons, missing alt text, and spacer overuse.
- Added block-tree transform helpers for group wrapping, insertion, replacement, and removal.
- Kept generic media/content CRUD in the main plugin to avoid ability overlap.

= 0.5.0 =
- Added block style-variation and style-support inspection.
- Added nested path-based block-tree mutation helpers.
- Added block lock and `allowedBlocks` helpers for container/tooling workflows.
- Kept the plugin Gutenberg-specific and non-overlapping with the main plugin's generic content/media abilities.

= 0.6.0 =
- Added style-book summary output for theme-oriented Gutenberg authoring.
- Added `templateLock`, inner-block insertion, duplication, movement, and text-replacement helpers for direct block editing.
- Added block-bindings inspection and update helpers.

= 0.7.0 =
- Added site-editor summary and `wp_navigation` CRUD abilities.
- Fixed navigation summaries so nested navigation items are counted correctly.

= 0.8.0 =
- Added site-editor reference graph inspection.
- Added reverse navigation usage lookup.

= 0.9.0 =
- Added reverse template-part usage lookup.
- Fixed template-part usage lookup so slug-based references work even when no directly retrievable template-part entity is resolved first.

= 0.10.0 =
- Added copy-fix suggestions on top of the existing copy evaluator.
- Added synced-pattern extraction from existing block trees.
- Added synced-pattern insertion into posts as reusable `core/block` references.

= 0.11.0 =
- Added reverse usage lookup for synced patterns referenced as `core/block`.
- Expanded section generation with pricing, team, timeline, gallery, and contact-map layouts.
- Added copy evaluation heuristics for weak headings, vague CTAs, dense paragraphs, and shouty copy.

= 0.7.0 =
- Added site-editor summary output for active theme, styles, templates, parts, navigation entities, and synced patterns.
- Added `wp_navigation` listing, retrieval, creation, and updating.
- Kept the new site-editor coverage Gutenberg-specific and separate from the main plugin's generic content abilities.

= 0.8.0 =
- Added site-editor reference graph inspection for templates and template parts.
- Added navigation-usage lookup so Gutenberg navigation references can be traced across site-editor entities.
- Kept the new reference analysis Gutenberg-specific and tied to block-theme/site-editor workflows.

= 0.9.0 =
- Added reverse usage lookup for template parts.
- Extended site-editor relationship tooling so shared template parts can be traced before editing.
