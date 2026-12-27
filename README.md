# MCP Abilities - Block Editor

Move a registration form below an event programme, reuse a contact section, or inspect the pages that use a shared pattern. This plugin gives an authenticated MCP client 67 WordPress abilities for working with blocks, patterns and Site Editor objects.

[![Release](https://img.shields.io/badge/version-0.20.43-blue)](https://downloads.devenia.com/mcp-abilities-block-editor.zip)
[![License](https://img.shields.io/badge/license-GPLv2%2B-blue)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress](https://img.shields.io/badge/WordPress-6.9%2B-blue)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple)](https://www.php.net/)

**Tested up to:** 7.2
**Stable tag:** 0.20.43
**License:** GPLv2 or later
**Tags:** mcp, gutenberg, block-editor, blocks, automation

## What It Does

The agent can inspect the active theme, available blocks and registered patterns before composing content. It can read a page as a nested block tree, change that tree, and save the resulting document through WordPress.

The same interface covers synced patterns, block-theme templates, template parts and navigation entities. Usage lookups help identify where a shared object is referenced before it is changed.

Generation abilities return proposed sections or pages. Creation and update abilities write WordPress objects. Validation, copy and design checks return findings for review; they do not establish that a page looks right or gives sound advice.

## The Real Workflow

1. Identify the exact page and the requested change.
2. Read its current blocks, theme context and relevant patterns.
3. Inspect references before changing a shared object.
4. Build the proposed content and check its structure.
5. Save through the relevant write ability with the intended status.
6. Check the saved page in the editor and at its published or preview URL, including mobile layout.

For example: “On the event page, move the registration section below the programme. Keep the form fields and review the result.” The agent still needs to identify the section and inspect the current tree before choosing its block paths.

## Why This Feels Different

The agent works with the site's registered blocks and WordPress objects. A paragraph inside a group remains part of that group. A synced pattern remains a shared WordPress object whose changes can affect multiple pages.

The plugin runs its core operations in WordPress with PHP. It does not require a hosted validation service or a browser runtime on the WordPress server. Your MCP client supplies the agent connection; normal human editing remains available.

## Before vs After

| Task | Manual work | With the plugin |
|---|---|---|
| Reorder a nested section | Find the section in List View and move it | Read the tree and move the identified block |
| Update a shared contact section | Locate the synced pattern and inspect references | Find its usage, then update the shared object |
| Start from an existing design | Find a suitable pattern and insert it | Discover registered patterns and create content from one |
| Review a proposed page | Inspect structure, links and appearance | Use structured findings alongside editor and browser review |

## Who It Is For

Editors and developers who use an MCP client to maintain WordPress block content. It is useful when the work includes repeated page changes or shared patterns. Template and template-part operations depend on the site's Site Editor support.

## Requirements

- WordPress 6.9 or newer, with its built-in Abilities API.
- PHP 8.0 or newer.
- The official WordPress MCP Adapter for access from an MCP client.
- An authenticated WordPress user with the capabilities required by each operation.

MCP Expose Abilities is an optional companion for exposure policy. It is not required by this plugin's bootstrap. Third-party blocks remain dependent on their owning plugins.

## Documentation

- [Plugin page](https://devenia.com/plugins/mcp-abilities-block-editor/)
- [WordPress Abilities API](https://developer.wordpress.org/apis/abilities-api/)
- [Dependency details](DEPENDENCIES.md)

## Start Here

Connect the MCP client to the site's configured adapter and discover the `gutenberg/*` abilities. Begin with `gutenberg/get-theme-context`, `gutenberg/list-patterns` and `gutenberg/get-post-blocks`. Confirm the post ID before writing.

## Abilities (67)

| Ability | Description |
|---------|-------------|
| `gutenberg/get-theme-context` | Return active-theme and block-theme context relevant to Gutenberg authoring |
| `gutenberg/get-style-guide` | Summarize theme spacing, typography, palette, and layout guidance |
| `gutenberg/get-style-book` | Return block-style-book style context and styled block data |
| `gutenberg/get-site-editor-summary` | Summarize site-editor objects such as templates, parts, styles, and navigations |
| `gutenberg/get-site-editor-references` | Inspect cross-references between site-editor objects |
| `gutenberg/list-available-blocks` | List registered Gutenberg blocks available on the site |
| `gutenberg/get-block-categories` | List Gutenberg block categories |
| `gutenberg/get-block-details` | Return metadata for a specific block type |
| `gutenberg/get-block-style-variations` | List style variations for a block type |
| `gutenberg/list-patterns` | List registered block patterns |
| `gutenberg/get-pattern` | Get a specific registered pattern |
| `gutenberg/list-synced-patterns` | List reusable synced patterns (`wp_block`) |
| `gutenberg/get-synced-pattern` | Get a synced pattern by ID |
| `gutenberg/block-guidance` | Recommend the right Gutenberg block or layout pattern for a scenario |
| `gutenberg/get-page-recipes` | Return landing-page or full-page recipe options |
| `gutenberg/get-section-recipes` | Return reusable section recipe options |
| `gutenberg/get-query-section-recipes` | Return dynamic query-loop section recipe options |
| `gutenberg/generate-landing-page` | Generate a structured Gutenberg landing page |
| `gutenberg/generate-section` | Generate a reusable section from recipe-style inputs |
| `gutenberg/generate-query-section` | Generate a dynamic `core/query` section |
| `gutenberg/validate-content` | Validate block-tree shape, mutation safety, and layout-risk styles |
| `gutenberg/audit-content` | Run Gutenberg-specific QA checks on content structure |
| `gutenberg/evaluate-design` | Run static layout/design checks and require rendered browser review for visual approval |
| `gutenberg/suggest-design-fixes` | Turn design findings into concrete remediation suggestions |
| `gutenberg/evaluate-copy` | Score copy quality and flag weak writing patterns |
| `gutenberg/suggest-copy-fixes` | Turn copy findings into rewrite suggestions |
| `gutenberg/analyze-content` | Analyze outline, links, media usage, and block usage |
| `gutenberg/evaluate-render-context` | Inspect the rendered page wrapper/context around Gutenberg content |
| `gutenberg/parse-content` | Parse Gutenberg content into a normalized block tree |
| `gutenberg/serialize-blocks` | Serialize normalized blocks back into valid Gutenberg markup |
| `gutenberg/get-post-blocks` | Read a post or page as structured Gutenberg blocks |
| `gutenberg/list-templates` | List block-theme templates |
| `gutenberg/get-template` | Get a block-theme template |
| `gutenberg/create-template` | Create a block-theme template |
| `gutenberg/update-template` | Update a block-theme template |
| `gutenberg/list-template-parts` | List block-theme template parts |
| `gutenberg/get-template-part` | Get a template part |
| `gutenberg/create-template-part` | Create a template part |
| `gutenberg/update-template-part` | Update a template part |
| `gutenberg/list-navigations` | List `wp_navigation` entities |
| `gutenberg/get-navigation` | Get a navigation entity |
| `gutenberg/create-navigation` | Create a navigation entity |
| `gutenberg/update-navigation` | Update a navigation entity |
| `gutenberg/find-navigation-usage` | Find where a navigation is referenced |
| `gutenberg/find-template-part-usage` | Find where a template part is referenced |
| `gutenberg/find-synced-pattern-usage` | Find where a synced pattern is used |
| `gutenberg/create-page-from-blocks` | Create a page directly from Gutenberg blocks |
| `gutenberg/create-synced-pattern` | Create a synced pattern (`wp_block`) |
| `gutenberg/update-synced-pattern` | Update a synced pattern |
| `gutenberg/extract-synced-pattern` | Extract existing blocks into a synced pattern |
| `gutenberg/insert-synced-pattern-into-post` | Insert a reusable synced pattern reference into a post |
| `gutenberg/create-page-from-pattern` | Create a page from a registered pattern |
| `gutenberg/create-landing-page` | Create a landing page from business inputs |
| `gutenberg/insert-pattern-into-post` | Insert a registered pattern into a post |
| `gutenberg/transform-blocks` | Apply structural block transforms |
| `gutenberg/mutate-block-tree` | Edit nested block trees by path |
| `gutenberg/set-block-lock` | Set block lock attributes |
| `gutenberg/set-allowed-blocks` | Set allowed child blocks for container blocks |
| `gutenberg/set-template-lock` | Set template-lock behavior |
| `gutenberg/insert-inner-block` | Insert a child block at a path |
| `gutenberg/duplicate-block` | Duplicate a block at a path |
| `gutenberg/move-block` | Move a block in the tree |
| `gutenberg/replace-block-text` | Replace text content inside matching blocks |
| `gutenberg/get-block-bindings` | Inspect Gutenberg block bindings |
| `gutenberg/set-block-bindings` | Update Gutenberg block bindings |
| `gutenberg/normalize-heading-levels` | Assign successive heading levels, capped at H6 |
| `gutenberg/update-post-blocks` | Save structured Gutenberg blocks back to a post |

## Usage Examples

These objects show an ability name and its parameters. Use the calling envelope required by your MCP client and adapter.

### Generate a section without saving it

```json
{
  "ability_name": "gutenberg/generate-section",
  "parameters": {
    "section": "feature-list",
    "title": "What your workshop includes",
    "body": "Bring a draft and work through it with the group.",
    "items": ["A guided review", "Time to revise", "A final checklist"]
  }
}
```

### Read the current page

```json
{
  "ability_name": "gutenberg/get-post-blocks",
  "parameters": {"post_id": 123}
}
```

### Save a complete document as a draft

This replaces the document's block content. On an existing page, first read the full tree and include every block that must be retained.

```json
{
  "ability_name": "gutenberg/update-post-blocks",
  "parameters": {
    "post_id": 123,
    "status": "draft",
    "blocks": [{
      "block_name": "core/paragraph",
      "attrs": {},
      "inner_blocks": [],
      "inner_html": "<p>Registration opens on Monday.</p>",
      "inner_content": ["<p>Registration opens on Monday.</p>"]
    }]
  }
}
```

## Safety and Ownership

WordPress permissions apply to writes. Post and page operations check the target object and publication capability where applicable. Site Editor writes require `edit_theme_options`. Editing a synced pattern can change every place that references it; inspect usage first.

Block transforms return proposed content. They do not save it. Pass the reviewed result to the appropriate write ability. Block paths are zero-based and refer to the input tree. For `move-block`, the destination parent is resolved against that original tree; `position` is the insertion index after removal, and omission appends.

Saved static blocks need matching attributes and HTML. Preserve the complete `inner_content` array, with one null slot per child. Mismatched slots are rejected. `wrap-in-group` creates a plain group and accepts `layout` attributes only; use an editor-authored block or pattern for styles that need different saved HTML.

`normalize-heading-levels` assigns successive levels in document order from `start_level`, capped at H6. It does not infer the semantic outline. Review the intended heading relationships before using it.

Structural validation and design/copy heuristics have limits. `evaluate-design` requires a rendered visual review; it cannot prove responsive appearance. Site plugins may add policy through `mcp_content_write_preflight` and style context through `mcp_block_editor_design_context`. These integrations are optional and do not intercept ordinary native WordPress saves.

## Installation


For update notifications in WordPress, install [Devenia MCP Updater](https://downloads.devenia.com/devenia-mcp-updater.zip). The updater is optional. You choose which plugins update automatically through WordPress.

1. Confirm the requirements and install the official WordPress MCP Adapter.
2. Download the [stable plugin ZIP](https://downloads.devenia.com/mcp-abilities-block-editor.zip).
3. In WordPress, open Plugins → Add New Plugin → Upload Plugin. Install and activate the ZIP.
4. Authenticate the MCP client and verify ability discovery.
5. Read a page before attempting a write.

## Recent Changes


### 0.20.43

- Load block tools, catalogs and mutation commands when WordPress registers abilities. Other plugins can still validate and save block content through the shared editing functions.

### 0.20.42

Add one dismissible Plugins-screen reminder when Devenia MCP Updater is missing or inactive, with persistent install or activate links. Automatic updates remain your choice in WordPress.

### 0.20.41

- Keep content operations within WordPress and PHP and preserve native editing.
- Keep the block serialization fixes from 0.20.36.

### 0.20.36

- Preserve parent HTML and child slots during insertion, duplication, removal and moves.
- Resolve move destinations before removing the source; reject moves into the source or its descendants.
- Update saved heading tags together with heading attributes and report invalid nested headings.
- Create the native wrapper when grouping blocks and reject attributes that require different saved markup.
- Reject mismatched child slots instead of silently discarding HTML.

Earlier changes are listed in [readme.txt](readme.txt).

## Contributing

Keep changes focused on WordPress block operations. Include a reproducible example and verify the affected public ability. Preserve native editing and keep provider integrations optional.

## License

[GNU General Public License v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

## Author

[basicus](https://profiles.wordpress.org/basicus/)

## Links

- [Plugin page](https://devenia.com/plugins/mcp-abilities-block-editor/)
- [Stable download](https://downloads.devenia.com/mcp-abilities-block-editor.zip)
