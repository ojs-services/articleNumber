# Article Number Plugin for OJS

[Türkçe](README_TR.md)

## Download

Get the package from the [Releases](https://github.com/ojs-services/articleNumber/releases) page, not from *Code > Download ZIP* (that is the source code, not the install package):

- OJS 3.3: `articleNumber-ojs3.3-<version>.tar.gz`
- OJS 3.4 and 3.5: `articleNumber-ojs3.4-3.5-<version>.tar.gz`

Install it in OJS under *Website > Plugins > Upload A New Plugin*.

A generic OJS **3.3** plugin that manages a digital-first **Article Number**
(*elocation-id*) as metadata **separate from the page-range field** — the way
digital-first journals actually identify articles (e.g. *PLoS ONE 15(4):
e0231470*, *Electron. J. Combin. 27 (2020) P2.16*).

OJS has no dedicated field for this, so editors squeeze the value into the
`pages` field. That breaks downstream metadata: Google Scholar indexes a fake
`firstpage = lastpage`, Crossref expects a separate `<item_number>`, and
PMC/PubMed need an `<elocation-id>`. This plugin fills that gap end-to-end while
**never touching core data** — in particular it **never writes to `pages`**.

**Requirements:** OJS 3.3.x · PHP 7.4–8.1 · MySQL/MariaDB. Works on single- and
multi-journal installs, the default theme, and custom themes. OMP/OPS are out of
scope. OJS 3.4 and 3.5 have their own package (2.x).

## Design contract

- **Data name = `workNumber`.** The value is stored under PKP's internal core
  property name `workNumber` in `publication_settings` (versioned,
  per-publication). The user-visible label is **"Article Number"**.
- **Read-only core.** The plugin only ever writes its own `workNumber`. It never
  modifies `pages` or any other core field.
- **Per-journal opt-in.** The feature is OFF by default; each journal enables it
  individually. When OFF, OJS behaviour is unchanged.
- **Injection, not forks.** Export integration (Crossref / JATS / Scholar, in
  later phases) attaches to existing output; export plugins are never forked.
- **Mutual exclusion is an export rule.** When an article number is present, the
  page range is suppressed in export output — both are never emitted together.

## What it does

| Area | Behaviour |
|---|---|
| Editor UI | "Article Number" field on the publication issue-entry form (after *Pages*), with usage guidance; the number of a published article cannot be changed. |
| Quick Submit | The same field is available in the Quick Submit import form. |
| Uniqueness | The same Article Number cannot be assigned to two articles in one journal; on an unpublished article this is blocked at save, and the plugin itself never writes a used number (at publication or in the migration). Scope is a per-journal setting (journal-wide by default; per-issue optional). A number that another article has only in *Pages* gives a warning; saving goes on. |
| Reader page | Shows "Article Number: X" on the article landing page (theme-independent); can be hidden per journal when the theme renders it itself. |
| Google Scholar | When an article number is set, `citation_firstpage` carries the number (as PLOS does) and no `citation_lastpage` is sent; the fake first = last page pair made from *Pages* is not sent. Nothing is added on version URLs (`article/view/ID/version/N`), where OJS core adds no Scholar tags either. |
| Crossref | Injects `<publisher_item><item_number item_number_type="article_number">` and drops `<pages>`; XSD-valid; no fork. |
| JATS | Replaces `<fpage>/<lpage>` with `<elocation-id>` (JATS4R-safe). |
| Citation | Style-aware mapping across the bundled CSL styles (e.g. APA "Article e298"); see *Known behavior & limitations*. |
| Migration | Back-fill `workNumber` from page-embedded numbers — from the settings panel (this journal) or the CLI tool (any/all journals). Derive only; `pages` is never written. |
| Numbering | Choose how numbers are given: by hand (default), year and sequence, continuous sequence, OJS submission number, random or your own format. An *Assign number* button sits next to the field. |
| Languages | English, Turkish, Spanish. In any other interface language the plugin's texts appear in English. |

## Status

Feature-complete and verified on OJS 3.3. The plugin has passed an independent
pre-release security and compatibility review (no Critical/High findings; PHP
7.4 / 8.1 clean; zero core-file changes; no export-plugin forks).

## Migration

Journals that historically stored article numbers in the `pages` field can
back-fill `workNumber`. The operation is a **derivation, not a move**: the source
`pages` value is read and copied — it is **never modified, in any mode**. Genuine
page ranges (e.g. `245-260`) are never auto-candidates; ambiguous values are
flagged for manual review; rollback removes only the values the tool itself
derived (manually entered Article Numbers are untouched).

**From the settings panel (this journal):** in the plugin's Settings, use
**Scan** to preview what would be converted (read-only), then **Apply** to copy
those numbers into the Article Number field, or **Undo** to remove them. Apply is
enabled only after a Scan, and is confirmation-gated. The Scan lists every value
that needs a manual check in full at the top of the result (publication ID,
issue, article title, the *Pages* value and why), followed by the counts:
articles in the journal (published and not), publication versions in total, and
what will be converted. Only the current version of each article is converted. Only published and scheduled articles are converted; articles still in progress or declined are skipped and shown as such (when an article is published, its number is filled in automatically if the *Pages* value looks like an article number that no other article uses; otherwise type it in the Issue form before publication).
**Download the full result (CSV)** gives one row per article: to convert, to
check by hand, skipped (real page range, already numbered, no pages).

**From the command line (any or all journals):**

```
php plugins/generic/articleNumber/tools/migrateArticleNumbers.php <dry-run|apply|rollback> [journalPath|all]
```

For large archives the panel locks **Apply** above a candidate threshold
(default 2000) and points to this CLI command, which is not subject to the
web-request timeout. **Scan** and **Undo** in the panel are never threshold-limited.

## Installation

1. Copy this folder to `plugins/generic/articleNumber/` in your OJS 3.3 install.
2. In OJS: **Settings → Website → Plugins → Generic Plugins**, enable
   *Article Number Plugin*.
3. Click **Settings** on the plugin row and tick *Enable the Article Number
   field for this journal*.

## Settings

- **Enable the Article Number field** — master per-journal switch (default off).
- **Show the Article Number in the article details block** — on by default,
  except when the active theme displays the Article Number itself: then it starts off, so the
  number isn't shown twice, and the settings window says so. Turn it on or off
  yourself and your choice is kept. Affects only the plugin's on-page item, not
  export or citation.
- **Derive the number from the pages value when an article is published** (on by default) — when an article is published or scheduled with no Article Number and its *Pages* value looks like an article number (the same rule as the Scan: for example `e0231470`), the value is copied into the field. Real page ranges and unclear values are left alone, a number typed by hand is never replaced, and *Pages* is never changed. A number that another article already uses (within the uniqueness scope below) is **not** written: a warning appears in the publish window before you publish and under the *Article Number* field, a notice also appears on the next page the person publishing opens (not on the publish screen itself), and the Scan lists the article for a manual check. The Scan and the migration follow the same rule, also when two articles would get the same number: neither is written. Publishing itself is not blocked. Switch it off here to go back to typing every number yourself.
- **Uniqueness scope** — *journal-wide* (default, recommended) requires each
  Article Number to be unique across the whole journal, matching the
  continuous-publishing / PLoS model; *per-issue* only enforces uniqueness within
  the same issue, for journals that still number within volumes/issues.
- **How should article numbers be given?** — one question. *By hand* (default): editors type every number, as before. *Year and sequence* (`e2601`, `e2602`, …; the sequence starts again each year; 2 or 3 digits). *Continuous sequence* (`e1`, `e2`, … or `e0001`; optional start number). *OJS submission number* (`e1234`). *Random* (`e4827`; 4 digits, 5 when the free 4-digit numbers run low, and the manager is told). *My own format*, under *Advanced*: build it from year, volume, issue and a counter by clicking the parts; the counter can start again each issue, each year or never. The letter before the digits (`e`) can be changed or left empty. Every way shows its next number, worked out from your journal's own numbers. Only one rule is fixed: a number already in use is not given again; the order is up to you.
- **Assign number** — when a way other than *By hand* is chosen, an unpublished article whose number is empty gets an *Assign number* button next to the *Article Number* field. The number goes into the field, the editor can change it, and *Save* keeps it. If the number is still empty when the article is published or scheduled, a number typed in *Pages* is used first (as before), a real page range means no number, and otherwise the chosen way gives one. This last step can be switched off. A published number never changes, and a new version keeps the number.
- **Carry on your own numbering** — *Scan* in the migration area looks at the numbers you already have and, when they follow one pattern, offers to carry on from the last one (a suggestion only; nothing changes until you save).
- **Numbers for older articles** — in the migration area, plain numbers such as “7” are copied only after you tick them (one by one or all together; nothing is ticked at first), and published articles that have neither a number nor *Pages* can be numbered in a separate, closed section: you see the list first (oldest first, each with its own publication year), then confirm, and *Undo* removes them again. Their citations change and a Crossref DOI record, if there is one, must be submitted again; the plugin does not send it.

## Usage

1. On an article's **Publication → Issue** tab, enter the Article Number in the
   field below *Pages*. Leave *Pages* empty: when an article number is set it
   is what shows where the article is. If both are filled, Crossref, JATS and
   Google Scholar use the Article Number; DOAJ, PubMed and other exports use Pages.
2. Once an article is **published**, its Article Number is locked (changing a
   number that was already deposited would break citation/indexing matches). Use the migration
   tool to back-fill published articles instead.

## Theme integration

The Article Number is shown on every theme by default (a details/sidebar item).
To place it **in your theme's own location — e.g. in place of the page range** —
use the `{article_number}` Smarty helper:

```smarty
{article_number publication=$publication assign="articleNumber"}
{if $articleNumber}Art. no. <b>{$articleNumber|escape}</b>
{elseif $publication->getData('pages')}p. <b>{$publication->getData('pages')|escape}</b>{/if}
```

See [docs/THEME-INTEGRATION.md](docs/THEME-INTEGRATION.md) for the full guide.

## Known behavior & limitations

1. **IEEE "Art. no." label** is applied only to the **primary on-page citation**.
   The AJAX style-switcher and the downloadable citation reflect the CSL
   `number`/`page` mapping, but not the label rewrite (OJS exposes no
   post-render citation hook).
2. **DOAJ and DataCite** exports have no discrete article-number/elocation
   field; the value is deliberately **never force-written** into a page field.
   This is a documented limitation — no data is corrupted.
3. **The JATS bridge** requires a JATS producer (e.g. the `jatsTemplate` plugin
   or a FullTextCreator) to be installed. The hook is canonical
   (`OAIMetadataFormat_JATS::findJats`); with no producer there is no JATS to
   amend.
4. **The number is written into the field only when you click *Assign number*** (or when the article is published with an empty number): OJS keeps the field's own value in sync with the publication, so the plugin never fills it behind your back.
5. **A published number does not change:** the form prevents changing or adding a
   published article's Article Number. To move legacy published content into the
   correct field (only when `pages` genuinely holds a stand-in number), use the
   migration tool, not the form. The tool changes neither the value nor `pages`,
   and does **not** auto-redeposit to Crossref.
6. **The migration tool is a derivation:** `pages` is read-only in every mode;
   genuine page ranges (e.g. `245-260`) are never auto-candidates; rollback
   removes only the values the tool itself derived.
7. **"Show the Article Number in the article details block"** setting: journals
   whose theme already renders the Article Number can turn
   this off to prevent a duplicate display (otherwise the number is shown
   twice). It affects only the plugin's own on-page card — **not** export, citation, or the Google Scholar fix.
8. **ABNT, Harvard and IEEE label the Article Number "p." (page)** — e.g.
   "p. e0500". The citation mapping is style-aware (since 1.5.0): styles that
   render the CSL `number` variable for `article-journal` (MLA) receive `number`
   only, and APA keeps its "Article e…" label. But ABNT/Harvard/IEEE never
   surface `number` for journal articles and force a "p." label/prefix on the
   `page` slot, so the number — while **visible and correct** — is shown with a
   page label. Removing it would require forking the bundled CSL files, which
   this plugin never does. Article-number label perfection in these styles is a
   separate, optional concern (cf. the IEEE "Art. no." note in item 1).
9. **RIS and BibTeX downloads carry the Article Number in a page field, not a
   canonical machine-readable one** (RIS → `SP`, BibTeX → `pages`). The value is
   present and correct, and the stored `pages` field never leaks. Writing it to
   BibTeX's canonical `eid` field would require forking the bundled `bibtex.csl`
   (not done — the plugin never forks CSL files). For RIS, writing to the `C7`
   ("article number") tag is technically achievable **without** a fork (via the
   `CitationStyleLanguage::citationDownloadDefaults` hook, redirecting the RIS
   template to the plugin's own copy), but `C7` is a de-facto convention with no
   guaranteed cross-tool round-trip; that uncertain gain against a permanent
   template-maintenance burden is why it is not implemented now. Canonical,
   standards-compliant article-number metadata is delivered through Crossref
   (`item_number`) and JATS (`elocation-id`). RIS `C7` may be revisited based on
   demand.

10. **Native XML export and import do not carry the Article Number.** An
    article exported and imported into another journal arrives without it; its
    *Pages* value does arrive.
11. **DOAJ, PubMed and TR Dizin exports** read the *Pages* field, not the Article
    Number. (Crossref reads the number; see above.)
12. **OAI-PMH:** none of the bundled formats (`oai_dc`, `oai_marc`, `marcxml`,
    `rfc1807`) carries the number. It appears as `elocation-id` only in a JATS
    format, and only where a JATS producer is installed (item 3).

## License

GNU GPL v3. See `LICENSE`.

