# Changelog

All notable changes to the **Article Number Plugin for OJS** are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/), and the
project aims to follow [Semantic Versioning](https://semver.org/).

Target platform: **OJS 3.3.x** (PHP 7.4–8.1). OJS 3.4 and 3.5 have their own package (2.x).

## [1.8.0.7] — 2026-12-25 — ojs3.3

### Added
- A typed Article Number that another article still has only in its *Pages* field now gives a warning under the field and in the publish window. Saving and publishing are not blocked.

### Türkçe
- Elle yazılan Makale Numarası başka bir makalenin yalnız *Sayfalar* alanında duruyorsa, alanın altında ve yayımlama penceresinde uyarı çıkar. Kayıt ve yayım engellenmez.

## [1.8.0.6] — 2026-12-25 — ojs3.3

### Added
- **Ways to give article numbers.** One question in the settings: by hand (default), year and sequence (`e2601`), continuous sequence (`e1`, `e0001`), OJS submission number (`e1234`), random (`e4827`) or your own format. Each way shows its next number; the letter before the digits can be changed or left empty. A number already in use is not given again, and neither is one still written in the *Pages* field of another article.
- **Assign number** button next to the Article Number field of an unpublished article, in the Issue form and in QuickSubmit. Two editors never get the same number.
- If the number is still empty when an article is published or scheduled, one is given automatically (can be switched off): a number written in *Pages* first, none when *Pages* holds a real page range, otherwise the chosen way. An article that was published before without a number is not numbered, since that would change how it is cited; the editor is told how to add one.
- Older articles: plain numbers in *Pages* (“7”) can be approved in bulk or one by one; published articles without a number can be numbered from a list (list first, then confirm; Undo removes). *Scan* can offer to carry on the pattern of the numbers you already have, keeping its digits (`e0231470` goes on as `e0231471`).

### Changed
- An update changes no journal's behaviour: the old suggestion setting is read as before (off → *By hand*; on → *My own format*, counter per issue).
- The Article Number field's help text is one short sentence; which export reads which field is explained in the README. After *Assign number* a short line says the number is kept only after *Save*.
- Plainer wording in the settings window and in the plugin description, in every language; no internal codes are shown there.
- Clearer notices when *Pages* holds something that could be a page or an article number, and when a number is already used by another article.

### Fixed
- A suggestion template such as `e26{:02d}` no longer produces `e262603` after `e2601`, `e2602`.
- After an update, new texts no longer show as `##key##` when the plugin files on the server keep an older date.

### Türkçe
- **Numara verme yolları.** Ayarlarda tek soru: elle (varsayılan), yıl ve sıra (`e2601`), kesintisiz sıra (`e1`, `e0001`), OJS gönderi numarası (`e1234`), rastgele (`e4827`) ya da kendi biçiminiz. Her yol bir sonraki numarayı gösterir; rakamlardan önceki harf değiştirilebilir ya da boş bırakılabilir. Kullanılmış bir numara, başka bir makalenin *Sayfalar* alanında duruyor olsa da, yeniden verilmez.
- Yayımlanmamış makalede Makale Numarası alanının yanında **Numara ver** düğmesi (Sayı formunda ve QuickSubmit'te). İki editör asla aynı numarayı almaz.
- Makale yayımlanırken ya da planlanırken numara hâlâ boşsa kendiliğinden verilir (kapatılabilir): önce *Sayfalar*'a yazılmış numara, *Sayfalar*'da gerçek bir sayfa aralığı varsa hiç, aksi hâlde seçilen yol. Daha önce numarasız yayımlanmış makaleye verilmez (atfı değişirdi); editöre nasıl ekleneceği söylenir.
- Eski makaleler: *Sayfalar*'daki düz sayılar (“7”) toplu ya da tek tek onaylanabilir; numarasız yayımlanmış makalelere liste gösterilip onaylanarak numara verilir (Geri Al kaldırır). *Tara*, eldeki numaraların düzenini hane sayısını koruyarak sürdürmeyi önerebilir (`e0231470` → `e0231471`).
- Güncelleme hiçbir derginin düzenini değiştirmez: eski öneri ayarı eskisi gibi okunur (kapalı → *Elle*; açık → *Kendi biçimim*, sayı başına sayaç).
- Alan açıklaması tek kısa cümle; ayar penceresi ve eklenti açıklaması her dilde sadeleşti, iç kodlar gösterilmiyor. *Sayfalar*'da sayfa mı makale numarası mı belli olmayan bir değer varsa ve bir numara başka makalede kullanılıyorsa uyarılar daha açık.
- Düzeltme: `e26{:02d}` gibi bir öneri şablonu `e2601`, `e2602`'den sonra artık `e262603` üretmiyor.
- Düzeltme: sunucudaki eklenti dosyalarının tarihi eski kaldığında, güncellemeden sonra yeni metinler artık `##anahtar##` olarak görünmüyor.

## [1.7.0.9] — 2026-11-27 — ojs3.3

### Changed
- A number that another article already uses is no longer written, at publication or by the migration (within the uniqueness setting). Before, it was written and only reported. Now the field stays empty, a warning shows in the publish window and under the Article Number field (a notice also appears on the next page the person publishing opens; publishing itself is not blocked), and the Scan lists the article for a manual check with the other submission's number. When two articles would get the same number, neither is written.
- A theme that answers for itself through `rendersArticleNumber()` is believed, yes or no, before the built-in list of themes that print the number.
- In an interface language the plugin has no translation for, its texts appear in English instead of `##key##` codes.

### Fixed
- The warning under the field said "in this issue" even when uniqueness covers the whole journal; it now follows the setting.
- The number generator no longer suggests a number that is already in use.
- The command-line migration now follows each journal's uniqueness setting.
- The active theme (and its parent) is now found by its folder, so a theme that declares it shows the number is really asked; before, only the built-in list of theme names took effect.
- On narrow screens the Scan table scrolls inside its own box instead of widening the settings window.
- If this package is installed on OJS 3.4 or 3.5 by mistake, it now stays inactive.

### Türkçe
- Başka bir makalenin kullandığı numara artık yayımda da göçte de yazılmaz (benzersizlik ayarına göre). Eskiden yazılıyor, yalnız bildiriliyordu. Şimdi alan boş kalır, yayım penceresinde ve Makale Numarası alanının altında uyarı çıkar (yayımlayan kişinin açtığı bir sonraki sayfada bildirim de görünür; yayımlama engellenmez), Tarama makaleyi öbür gönderinin numarasıyla elle kontrol listesine alır. İki makaleye aynı numara düşecekse hiçbirine yazılmaz.
- `rendersArticleNumber()` ile yanıtını kendisi veren temaya, evet de hayır da dese, yerleşik tema listesinden önce uyulur.
- Eklentinin çevirisi olmayan bir arayüz dilinde metinleri `##anahtar##` kodları yerine İngilizce görünür.
- Alanın altındaki uyarı, benzersizlik tüm dergi için olsa bile "bu sayıda" diyordu; artık ayarı izler.
- Numara üreteci artık kullanımdaki bir numarayı önermez.
- Komut satırı göçü artık her derginin benzersizlik ayarına uyar.
- Etkin tema (ve üst teması) artık klasöründen bulunuyor; numarayı gösterdiğini bildiren tema gerçekten soruluyor. Eskiden yalnız yerleşik tema adı listesi işe yarıyordu.
- Dar ekranlarda Tarama tablosu ayar penceresini genişletmek yerine kendi kutusunda kaydırılır.
- Bu paket yanlışlıkla OJS 3.4 ya da 3.5'e kurulursa artık etkisiz kalır.

## [1.7.0.8] — 2026-11-24 — ojs3.3

### Added
- When an article is published or scheduled with no Article Number and its Pages value follows the same rule as the Scan (for example `e0231470`), the number is filled in automatically. One setting in the plugin's Settings, on by default: "Derive the number from the pages value when an article is published". Real page ranges and unclear values are left alone, a number typed by hand is never replaced, and Pages is never changed. Numbers filled in this way can be removed with Undo.

### Changed
- The Scan summary reads "N published or scheduled, M in progress or declined" (scheduled articles are converted).

### Türkçe
- Makale Numarası olmadan yayımlanan ya da zamanlanan bir makalenin Sayfalar değeri Tarama ile aynı kurala uyuyorsa (örneğin `e0231470`) numara kendiliğinden yazılır. Eklenti Ayarları'nda tek ayar, varsayılan açık: "Makale yayımlanırken numarayı sayfa değerinden türet". Gerçek sayfa aralıklarına ve belirsiz değerlere dokunulmaz, elle girilmiş numara hiçbir zaman ezilmez, Sayfalar değişmez. Böyle yazılan numaralar Geri al ile kaldırılabilir.
- Tarama özeti "N yayımlanmış ya da zamanlanmış, M devam eden ya da reddedilmiş" der (zamanlanmışlar dönüştürülür).

## [1.7.0.7] — 2026-11-24 — ojs3.3

### Changed
- On sites that use Atlas, Nivo, Axis or JournalPlus (or a theme that declares it) the article-page block starts off, because the theme already shows the number; anyone who wants it can turn it on.
- The duplicate-number message follows the uniqueness setting: "in this issue" when uniqueness is per issue, "in this journal" otherwise (same as the 3.4/3.5 package).
- The Article Number field help text and the README no longer say that filling both fields produces broken metadata. They now say what happens: if both are filled, Crossref, JATS and Google Scholar use the Article Number; DOAJ, PubMed and other exports use Pages.

### Türkçe
- Atlas, Nivo, Axis ya da JournalPlus (veya bunu bildiren bir tema) kullanan sitelerde makale sayfasındaki blok kapalı başlar, çünkü tema numarayı zaten gösterir; isteyen açabilir.
- Yinelenen numara iletisi benzersizlik ayarını izler: sayı başına ise "bu sayıda", değilse "bu dergide" (3.4/3.5 paketiyle aynı).
- Makale Numarası alanının yardım metni ve README artık ikisini birden doldurmanın bozuk metaveri ürettiğini söylemez; olanı söyler: ikisi de doluysa Crossref, JATS ve Google Scholar Makale Numarasını kullanır; DOAJ, PubMed ve diğer dışa aktarımlar Sayfalar alanını kullanır.

## [1.7.0.6] — 2026-11-24 — ojs3.3

### Changed
- The migration (Scan / Apply / command line) converts only published and scheduled articles. Articles in progress or declined are skipped and reported as "not published"; they get their number in the Issue form before publication, or from a later Scan once published. The CSV lists them with that reason.

### Türkçe
- Taşıma (Tara / Uygula / komut satırı) yalnız yayımlanmış ve zamanlanmış makaleleri dönüştürür. Devam eden ya da reddedilen makaleler "yayımlanmamış" olarak atlanır ve bildirilir; numarayı yayımdan önce Sayı formunda alır ya da yayımlandıktan sonraki bir Taramada. CSV bunları bu nedenle listeler.

## [1.7.0.5] — 2026-11-24 — ojs3.3

### Added
- The migration Scan lists every value that needs a manual check in full, at the top of the result: publication ID, issue, article title, the *Pages* value and why it needs a check (before, only the first 25 were listed on the CLI and none in the settings window).
- The full Scan result can be downloaded as CSV, one row per article (to convert, manual check, skipped, already numbered).
- The Scan shows the counts of articles (published and not) and of publication versions separately, and says that only the current version of each article is converted.

### Changed
- The article-page item starts off when the active theme (Atlas, Nivo, Axis, JournalPlus, or a theme that declares `rendersArticleNumber()`) prints the number itself. A choice made in the settings window is kept.
- Roman-numeral page ranges such as `II-XV` are treated as real page ranges and skipped, as in the 3.4/3.5 package; they are no longer listed for manual check.

### Türkçe
- Taşıma taraması, elle kontrol gerektiren her değeri sonucun en üstünde tam liste olarak gösterir: yayın no, sayı, makale başlığı, *Sayfalar* değeri ve nedeni (önceden komut satırında yalnız ilk 25, ayar penceresinde hiç gösterilmiyordu).
- Tam tarama sonucu makale başına bir satırla CSV olarak indirilebilir (dönüştürülecek, elle kontrol, atlanan, zaten numaralı).
- Tarama, makale (yayımlanmış ve diğer) ve yayın sürümü sayılarını ayrı gösterir ve yalnız her makalenin güncel sürümünün dönüştürüldüğünü söyler.
- Etkin tema (Atlas, Nivo, Axis, JournalPlus ya da `rendersArticleNumber()` bildiren bir tema) numarayı kendisi basıyorsa makale sayfasındaki öğe kapalı başlar; ayar penceresinde yapılan seçim korunur.
- `II-XV` gibi Roma rakamlı sayfa aralıkları, 3.4/3.5 paketindeki gibi gerçek sayfa aralığı sayılıp atlanır; artık elle kontrol listesine girmez.

## [1.7.0.4] — 2026-11-23 — ojs3.3

### Changed
- Google Scholar: nothing is added on version URLs (`article/view/ID/version/N`). OJS core adds no Scholar tags there, so the article number alone would have been a stray tag.
- The Smarty `{article_number}` helper registration is guarded against a second registration.
- README: Known limits now cover Native XML, DOAJ / PubMed / TR Dizin, OAI-PMH and themes that print the number themselves. Turkish README added.

## [1.7.0.3] — 2026-11-22 — ojs3.3

### Changed
- Google Scholar: for an article with a number, `citation_firstpage` carries the number and no `citation_lastpage` is sent. Articles without a number are unchanged.

## [1.7.0.2] — 2026-11-20 — ojs3.3

### Changed
- The article number in the on-page citation is HTML-escaped, in every citation style.
- Google Scholar tags follow the version of the article the reader is viewing.
- `version.xml` declares the OJS 3.3.0.x compatibility.

## [1.7.0.1] — 2026-10-08 — ojs3.3

### Added
- Spanish (es_ES) translation.

## [1.7.0.0] — 2026-09-30 — ojs3.3

### Changed
- Adopted the standard product packaging scheme: four-part version numbering
  (`1.7.0.0`), the `ojs3.3` line branch/tag naming (`ojs3.3-1.7.0.0`), and the
  per-line Drive folder layout. No functional change — 1.7.0 and 1.7.0.0 are
  the same plugin build.

## [1.7.0] — 2026-07-08

### Added
- **Article Number in the issue table of contents.** The Article Number now
  appears in each article's entry on the issue contents page, in the place a page
  number normally occupies — so digital-first articles (with no page range) show
  a locator in the listing instead of a blank. It works out of the box on themes
  that use the standard article-summary template (e.g. the **default** and
  **Manuscript** themes), via the `Templates::Issue::Issue::Article` hook; a theme
  that renders its own article summary can place it with the `{article_number}`
  helper.
- Per-journal **"Show the Article Number in the issue table of contents"** toggle
  (on by default; turn it off when the theme renders it there itself, to avoid a
  duplicate).

### Changed
- On the article page, the Article Number item now appears **just after the
  galley links and before the publication date** — a more natural place for a
  locator — instead of at the very bottom of the details sidebar. Themes that
  place the item themselves are unaffected.

## [1.6.0] — 2026-07-07

First public release. A digital-first **Article Number** (*elocation-id*) for
OJS, stored separately from the page-range field and integrated end-to-end —
editor entry, reader display, Crossref, JATS, Google Scholar, and citations —
without ever touching core data or forking any export plugin.

### Editing
- "Article Number" field on the publication **Issue** form (after *Pages*) and in
  the **QuickSubmit** import form, both gated by a per-journal opt-in.
- **Uniqueness enforcement**: the same Article Number cannot be saved on two
  articles in one journal; duplicates on an unpublished article are blocked on
  save. Scope is configurable per journal — **journal-wide by default**
  (the continuous-publishing / PLoS model) or per-issue.
- Once an article is **published**, its Article Number is locked, so a deposited
  coordinate cannot be silently changed.

### Reader & metadata
- Shows the Article Number on the article page (theme-independent; can be hidden
  per journal when the active theme renders it itself).
- **Google Scholar**: suppresses the fake `citation_firstpage`/`citation_lastpage`
  pair when an Article Number is set.
- **Crossref**: injects `<publisher_item><item_number item_number_type="article_number">`
  and drops `<pages>`; validates against the official Crossref schema.
- **JATS**: replaces `<fpage>/<lpage>` with `<elocation-id>` (JATS4R-safe).
- **Citations**: style-aware mapping across the bundled CSL styles (e.g. APA
  "Article e…"), with documented limits for styles that have no native article-
  number slot. See the README.

### Migration
- Back-fill `workNumber` from page-field article numbers — from the **settings
  panel** (Scan → Apply → Undo, this journal) or the **CLI tool** (any/all
  journals). It is a derivation: `pages` is read-only in every mode, genuine page
  ranges are never auto-candidates, and Undo removes only tool-derived values.
- Large archives are routed to the CLI above a per-journal candidate threshold
  (default 2000); panel Scan and Undo are never limited.

### Tools & extensibility
- Optional, default-off **generator** that suggests the next sequential number
  (template-driven, per journal+issue) without ever constraining the field.
- `{article_number}` Smarty helper for theme developers
  (see [docs/THEME-INTEGRATION.md](docs/THEME-INTEGRATION.md)).

### Architecture
- Single OJS generic plugin: **zero core-file changes, no export-plugin forks**,
  hook-based integration only. Data is stored under PKP's internal property name
  `workNumber` for a zero-migration hand-off if OJS core ships the field natively.
- All migration, classification, and uniqueness logic lives in one
  `ArticleNumberService` (single source of truth).
- English / Turkish locale parity throughout.
- Passed an independent pre-release security and compatibility review with no
  Critical/High findings (PHP 7.4 / 8.1 clean).

---

## Development history (pre-release)

Condensed record of the phased build that led to 1.6.0.

### [1.5.0] — 2026-06-25 — Style-aware citations
- Fixed MLA printing the Article Number twice; reworked the citation mapping to
  be style-aware (native-`number` styles get `number` only, APA keeps its
  "Article e…" label, the rest carry the value in the page slot so the locator is
  never lost). No CSL file modified.

### [1.4.0] — 2026-06-18 — Uniqueness enforcement
- Added per-journal Article Number uniqueness (hard block on save for unpublished
  articles; migration reports duplicates instead of blocking) with a journal-wide
  / per-issue scope setting.

### [1.3.0] — 2026-06-13 — QuickSubmit support
- Added the Article Number field to the QuickSubmit form via hooks (no fork),
  persisting `workNumber` before publish and for queued submissions.

### [1.2.0] — 2026-06-08 — Details-block toggle
- Added the per-journal "Show the Article Number in the article details block"
  setting so themes that render it themselves don't show it twice.

### [1.1.0] — 2026-06-03 — Theme integration
- Added the `{article_number}` Smarty helper and the theme-developer guide.

### [1.0.0] — 2026-06-01 — Feature-complete core (OJS 3.3)
- Plugin skeleton; runtime `workNumber` schema injection persisted to
  `publication_settings`; per-journal opt-in (default off) with graceful
  hand-off if core ever provides the field.
- Editor field with mutual-exclusion guidance and published-coordinate lock.
- Frontend display + Google Scholar fix; Crossref injection (XSD-valid); JATS
  `elocation-id` bridge; CSL citation mapping.
- CLI migration tool (dry-run / apply / rollback; `pages` never written) and the
  optional sequential-number generator.
