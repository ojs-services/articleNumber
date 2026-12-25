# Changelog

All notable changes to the **Article Number Plugin for OJS** (OJS 3.4 and 3.5 package) are documented here.

## [2.1.0.6] — 2026-12-25 — ojs3.4-3.5

### Added
- A typed Article Number that another article still has only in its *Pages* field now gives a warning under the field and in the publish window. Saving and publishing are not blocked.

### Türkçe
- Elle yazılan Makale Numarası başka bir makalenin yalnız *Sayfalar* alanında duruyorsa, alanın altında ve yayımlama penceresinde uyarı çıkar. Kayıt ve yayım engellenmez.

## [2.1.0.5] — 2026-12-24 — ojs3.4-3.5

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

### Türkçe
- **Numara verme yolları.** Ayarlarda tek soru: elle (varsayılan), yıl ve sıra (`e2601`), kesintisiz sıra (`e1`, `e0001`), OJS gönderi numarası (`e1234`), rastgele (`e4827`) ya da kendi biçiminiz. Her yol bir sonraki numarayı gösterir; rakamlardan önceki harf değiştirilebilir ya da boş bırakılabilir. Kullanılmış bir numara, başka bir makalenin *Sayfalar* alanında duruyor olsa da, yeniden verilmez.
- Yayımlanmamış makalede Makale Numarası alanının yanında **Numara ver** düğmesi (Sayı formunda ve QuickSubmit'te). İki editör asla aynı numarayı almaz.
- Makale yayımlanırken ya da planlanırken numara hâlâ boşsa kendiliğinden verilir (kapatılabilir): önce *Sayfalar*'a yazılmış numara, *Sayfalar*'da gerçek bir sayfa aralığı varsa hiç, aksi hâlde seçilen yol. Daha önce numarasız yayımlanmış makaleye verilmez (atfı değişirdi); editöre nasıl ekleneceği söylenir.
- Eski makaleler: *Sayfalar*'daki düz sayılar (“7”) toplu ya da tek tek onaylanabilir; numarasız yayımlanmış makalelere liste gösterilip onaylanarak numara verilir (Geri Al kaldırır). *Tara*, eldeki numaraların düzenini hane sayısını koruyarak sürdürmeyi önerebilir (`e0231470` → `e0231471`).
- Güncelleme hiçbir derginin düzenini değiştirmez: eski öneri ayarı eskisi gibi okunur (kapalı → *Elle*; açık → *Kendi biçimim*, sayı başına sayaç).
- Alan açıklaması tek kısa cümle; ayar penceresi ve eklenti açıklaması her dilde sadeleşti, iç kodlar gösterilmiyor. *Sayfalar*'da sayfa mı makale numarası mı belli olmayan bir değer varsa ve bir numara başka makalede kullanılıyorsa uyarılar daha açık.
- Düzeltme: `e26{:02d}` gibi bir öneri şablonu `e2601`, `e2602`'den sonra artık `e262603` üretmiyor.

## [2.0.0.11] — 2026-11-27 — ojs3.4-3.5

First release for OJS 3.4.0.x and 3.5.0.x. One package for both.

- Article Number field on the publication Issue form, kept separate from *Pages*. The same number cannot be saved on two articles; a published article's number is locked.
- Shown on the article page and in the issue contents. On sites that use Atlas, Nivo, Axis or JournalPlus (or a theme that declares it) the article-page block starts off, because the theme already shows the number; anyone who wants it can turn it on, and a choice made in the settings window is kept. A theme that answers for itself (`rendersArticleNumber()`) is believed, yes or no, before the built-in list.
- Google Scholar: the article number as `citation_firstpage`, no `citation_lastpage`.
- Crossref `item_number`, JATS `elocation-id`, and the number in the citation.
- Copy article numbers typed into *Pages* to the new field (settings window or command line), with undo. `pages` is never changed; Roman-numeral ranges are treated as real page ranges. The Scan lists every value that needs a manual check in full at the top, shows articles and publication versions as separate counts, and the full result can be downloaded as CSV. Only published and scheduled articles are converted; articles in progress or declined are skipped and reported as such. When an article is published or scheduled with no Article Number and its Pages value follows the same rule as the Scan, the number is filled in automatically (one setting, on by default; a number typed by hand is never replaced).
- A number that another article already uses is never written, at publication or by the migration (within the uniqueness setting): a warning shows in the publish window and under the field, and the Scan lists the article for a manual check with the other submission's number.
- English, Turkish, Spanish, Portuguese (Portugal, Brazil). In other interface languages the plugin's texts appear in English.
- If this package is installed on OJS 3.3 by mistake, it stays inactive and the plugin list says which package to install; the site keeps working.
- Known limits in the README.

### Türkçe
OJS 3.4.0.x ve 3.5.0.x için ilk sürüm; tek paket ikisinde de çalışır.

- Yayın Sayı sekmesinde Makale Numarası alanı, *Sayfalar*'dan ayrı. Aynı numara iki makalede kaydedilemez; yayımlanmış makalenin numarası kilitlidir.
- Makale sayfasında ve sayı içindekilerde gösterilir. Atlas, Nivo, Axis ya da JournalPlus (veya bunu bildiren bir tema) kullanan sitelerde makale sayfasındaki blok kapalı başlar, çünkü tema numarayı zaten gösterir; isteyen açabilir, ayar penceresinde yapılan seçim korunur. Yanıtını kendisi veren tema (`rendersArticleNumber()`) evet de hayır da dese, yerleşik listeden önce ona uyulur.
- Google Scholar: makale numarası `citation_firstpage` olarak gider, `citation_lastpage` gönderilmez.
- Crossref `item_number`, JATS `elocation-id` ve atıfta numara.
- *Sayfalar*'a yazılmış makale numaralarını yeni alana kopyalama (ayar penceresi ya da komut satırı), geri alma ile. `pages` hiç değişmez; Roma rakamlı aralıklar gerçek sayfa aralığı sayılır. Tarama, elle kontrol gerektiren her değeri en üstte tam liste olarak gösterir; makale ve yayın sürümü sayıları ayrı verilir; tam sonuç CSV olarak indirilebilir. Yalnız yayımlanmış ve zamanlanmış makaleler dönüştürülür; devam eden ya da reddedilenler atlanır ve öyle bildirilir. Makale Numarası olmadan yayımlanan ya da zamanlanan bir makalenin Sayfalar değeri Tarama ile aynı kurala uyuyorsa numara kendiliğinden yazılır (tek ayar, varsayılan açık; elle girilmiş numara hiçbir zaman ezilmez).
- Başka bir makalenin kullandığı numara, yayımda da göçte de hiçbir zaman yazılmaz (benzersizlik ayarına göre): yayım penceresinde ve alanın altında uyarı çıkar, Tarama makaleyi öbür gönderinin numarasıyla elle kontrol listesine alır.
- İngilizce, Türkçe, İspanyolca, Portekizce (Portekiz, Brezilya). Başka arayüz dillerinde eklenti metinleri İngilizce görünür.
- Bu paket yanlışlıkla OJS 3.3'e kurulursa etkisiz kalır ve eklenti listesi hangi paketin kurulacağını söyler; site çalışmaya devam eder.
- Bilinen sınırlar README'de.
