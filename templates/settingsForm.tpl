{**
 * plugins/generic/articleNumber/templates/settingsForm.tpl
 *
 * Article Number Plugin for OJS — per-journal settings form.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *}
<script>
	$(function() {ldelim}
		$('#articleNumberSettingsForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form
	class="pkp_form"
	id="articleNumberSettingsForm"
	method="post"
	action="{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}"
>
	<div id="articleNumberSettings">
		<style>
			#articleNumberSettings .section { margin-bottom: 14px; }
			#articleNumberSettings .section.anpTight { margin-bottom: 2px; }
			#articleNumberSettings .section > p.pkp_help_text { margin-top: 0; margin-bottom: 0; }
			#anpNumbering .anpSub label { font-weight: 600; }
			#anpAuto label { font-weight: normal; font-size: inherit; }
			#anpAuto input[type=checkbox] { margin-right: 7px; }
		</style>

		<div id="description">{translate key="plugins.generic.articleNumber.description"}</div>

		<h3>{translate key="plugins.generic.articleNumber.settings.title"}</h3>

		{csrf}
		{include file="controllers/notification/inPlaceNotification.tpl" notificationId="articleNumberSettingsFormNotification"}

		{fbvFormArea id="articleNumberSettingsFormArea"}
			{fbvFormSection list=true class="anpTight"}
				{fbvElement
					type="checkbox"
					id="enableWorkNumber"
					value="1"
					checked=$enableWorkNumber
					label="plugins.generic.articleNumber.settings.enableWorkNumber"
				}
			{/fbvFormSection}
			{fbvFormSection}
				<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.settings.enableWorkNumber.description"}</p>
			{/fbvFormSection}
			{fbvFormSection}
				<div id="anpNumbering">
					<style>
						#anpNumbering .anpMethod { margin: 0 0 10px; padding: 8px 10px; border: 1px solid #ddd; border-radius: 3px; background: #fafafa; }
						#anpNumbering .anpMethodHead { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 14px; }
						#anpNumbering .anpMethodHead label { font-weight: 600; margin: 0; }
						#anpNumbering .anpExampleWrap { color: #555; }
						#anpNumbering .anpExampleWrap code { font-weight: 600; color: #222; }
						#anpNumbering .anpSub { margin: 6px 0 2px 22px; display: none; }
						#anpNumbering .anpSub label { display: inline-block; margin-right: 6px; }
						#anpNumbering .anpSub input[type=text], #anpNumbering .anpSub select { width: auto; min-width: 70px; margin-right: 12px; }
						#anpNumbering .anpHelp { margin: 2px 0 0 22px; color: #555; font-size: 12px; }
						#anpNumbering summary { cursor: pointer; font-weight: 600; margin: 4px 0 8px; }
						#anpNumbering .anpToken { margin: 0 4px 4px 0; }
						#anpNumbering .anpNotice { color: #8a4b00; }
					</style>
					<h3>{translate key="plugins.generic.articleNumber.numbering.title"}</h3>
					<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.numbering.intro"}</p>
					{if $randomUpgraded}<p class="anpNotice"><strong>{translate key="plugins.generic.articleNumber.numbering.randomUpgraded"}</strong></p>{/if}

					<div class="anpMethod">
						<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="manual" {if $numbering.method == 'manual'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.manual"}</label></div>
						<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.manual.help"}</div>
					</div>

					<div class="anpMethod">
						<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="yearSeq" {if $numbering.method == 'yearSeq'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.yearSeq"}</label>
							<span class="anpExampleWrap">{translate key="plugins.generic.articleNumber.numbering.next"} <code class="anpExample" data-method="yearSeq">{if $numberingExamples.yearSeq}{$numberingExamples.yearSeq|escape}{else}&ndash;{/if}</code></span></div>
						<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.yearSeq.help"}</div>
						<div class="anpSub" data-for="yearSeq"><label for="numberYearWidth">{translate key="plugins.generic.articleNumber.option.counterDigits"}</label>
							<select name="numberYearWidth" id="numberYearWidth"><option value="2" {if $numbering.yearSeqWidth == 2}selected="selected"{/if}>2</option><option value="3" {if $numbering.yearSeqWidth == 3}selected="selected"{/if}>3</option>{if $numbering.yearSeqWidth > 3}<option value="{$numbering.yearSeqWidth|escape}" selected="selected">{$numbering.yearSeqWidth|escape}</option>{/if}</select>
							<span class="pkp_help_text">{translate key="plugins.generic.articleNumber.option.counterDigits.example"}</span></div>
					</div>

					<div class="anpMethod">
						<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="continuous" {if $numbering.method == 'continuous'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.continuous"}</label>
							<span class="anpExampleWrap">{translate key="plugins.generic.articleNumber.numbering.next"} <code class="anpExample" data-method="continuous">{if $numberingExamples.continuous}{$numberingExamples.continuous|escape}{else}&ndash;{/if}</code></span></div>
						<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.continuous.help"}</div>
						<div class="anpSub" data-for="continuous"><label for="numberContWidth">{translate key="plugins.generic.articleNumber.option.counterDigits"}</label>
							<select name="numberContWidth" id="numberContWidth"><option value="0" {if $numbering.contWidth == 0}selected="selected"{/if}>{translate key="plugins.generic.articleNumber.option.noPadding"}</option><option value="4" {if $numbering.contWidth == 4}selected="selected"{/if}>4</option><option value="5" {if $numbering.contWidth == 5}selected="selected"{/if}>5</option>{if $numbering.contWidth > 0 && $numbering.contWidth != 4 && $numbering.contWidth != 5}<option value="{$numbering.contWidth|escape}" selected="selected">{$numbering.contWidth|escape}</option>{/if}</select>
							<span class="pkp_help_text">{translate key="plugins.generic.articleNumber.option.counterDigits.exampleCont"}</span><br>
							<label for="numberContStart">{translate key="plugins.generic.articleNumber.option.firstNumber"}</label>
							<input type="text" name="numberContStart" id="numberContStart" value="{$numbering.contStart|escape}" size="6"></div>
					</div>

					<div class="anpMethod">
						<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="submissionId" {if $numbering.method == 'submissionId'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.submissionId"}</label>
							<span class="anpExampleWrap">{translate key="plugins.generic.articleNumber.numbering.example"} <code class="anpExample" data-method="submissionId">{if $numberingExamples.submissionId}{$numberingExamples.submissionId|escape}{else}&ndash;{/if}</code></span></div>
						<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.submissionId.help"}</div>
					</div>

					<div class="anpMethod">
						<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="random" {if $numbering.method == 'random'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.random"}</label>
							<span class="anpExampleWrap">{translate key="plugins.generic.articleNumber.numbering.example"} <code class="anpExample" data-method="random">{if $numberingExamples.random}{$numberingExamples.random|escape}{else}&ndash;{/if}</code></span></div>
						<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.random.help"}</div>
						<div class="anpSub" data-for="random"><label for="numberRandomDigits">{translate key="plugins.generic.articleNumber.option.randomDigits"}</label>
							<select name="numberRandomDigits" id="numberRandomDigits"><option value="4" {if $numbering.randomDigits == 4}selected="selected"{/if}>4</option><option value="5" {if $numbering.randomDigits == 5}selected="selected"{/if}>5</option></select></div>
					</div>

					<div class="anpSub" data-for-methods="yearSeq continuous submissionId random" style="margin-left:0">
						<label for="numberPrefix">{translate key="plugins.generic.articleNumber.option.prefix"}</label>
						<input type="text" name="numberPrefix" id="numberPrefix" value="{$numbering.prefix|escape}" size="6" maxlength="10">
						<span class="pkp_help_text">{translate key="plugins.generic.articleNumber.option.prefix.help"}</span>
					</div>

					<details class="anpAdvanced" {if $numbering.method == 'custom'}open="open"{/if}>
						<summary>{translate key="plugins.generic.articleNumber.numbering.advanced"}</summary>
						<div class="anpMethod">
							<div class="anpMethodHead"><label><input type="radio" name="numberingMethod" value="custom" {if $numbering.method == 'custom'}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.method.custom"}</label>
								<span class="anpExampleWrap">{translate key="plugins.generic.articleNumber.numbering.next"} <code class="anpExample" data-method="custom">{if $numberingExamples.custom}{$numberingExamples.custom|escape}{else}&ndash;{/if}</code></span></div>
							<div class="anpHelp">{translate key="plugins.generic.articleNumber.method.custom.help"}</div>
							<div class="anpSub" data-for="custom">
								<div><label for="numberCustomFormat">{translate key="plugins.generic.articleNumber.custom.format"}</label>
									<input type="text" id="anpFormatView" value="" size="30" maxlength="120" autocomplete="off">
										<input type="hidden" name="numberCustomFormat" id="numberCustomFormat" value="{$numbering.customFormat|escape}"></div>
								<div style="margin:4px 0">
									<button type="button" class="pkp_button anpToken" data-token="{ldelim}yil{rdelim}">{translate key="plugins.generic.articleNumber.custom.token.year"}</button><button type="button" class="pkp_button anpToken" data-token="{ldelim}yil2{rdelim}">{translate key="plugins.generic.articleNumber.custom.token.year2"}</button><button type="button" class="pkp_button anpToken" data-token="{ldelim}cilt{rdelim}">{translate key="plugins.generic.articleNumber.custom.token.volume"}</button><button type="button" class="pkp_button anpToken" data-token="{ldelim}sayi{rdelim}">{translate key="plugins.generic.articleNumber.custom.token.issue"}</button><button type="button" class="pkp_button anpToken" data-token="{ldelim}sira{rdelim}">{translate key="plugins.generic.articleNumber.custom.token.counter"}</button>
								</div>
								<div class="pkp_help_text" style="margin-bottom:6px">{translate key="plugins.generic.articleNumber.custom.format.help"}</div>
								<label for="numberCustomWidth">{translate key="plugins.generic.articleNumber.option.counterDigits"}</label>
								<select name="numberCustomWidth" id="numberCustomWidth"><option value="0" {if $numbering.customWidth == 0}selected="selected"{/if}>{translate key="plugins.generic.articleNumber.option.noPadding"}</option><option value="2" {if $numbering.customWidth == 2}selected="selected"{/if}>2</option><option value="3" {if $numbering.customWidth == 3}selected="selected"{/if}>3</option><option value="4" {if $numbering.customWidth == 4}selected="selected"{/if}>4</option></select>
								<span class="pkp_help_text">{translate key="plugins.generic.articleNumber.option.counterDigits.example"}</span><br>
								<label for="numberCustomReset">{translate key="plugins.generic.articleNumber.custom.reset"}</label>
								<select name="numberCustomReset" id="numberCustomReset"><option value="issue" {if $numbering.customReset == 'issue'}selected="selected"{/if}>{translate key="plugins.generic.articleNumber.custom.reset.issue"}</option><option value="year" {if $numbering.customReset == 'year'}selected="selected"{/if}>{translate key="plugins.generic.articleNumber.custom.reset.year"}</option><option value="never" {if $numbering.customReset == 'never'}selected="selected"{/if}>{translate key="plugins.generic.articleNumber.custom.reset.never"}</option></select>
							</div>
						</div>
					</details>

					<div id="anpManualNote" class="pkp_help_text" style="margin-top:8px">{translate key="plugins.generic.articleNumber.numbering.manualNote"}</div>
					<div id="anpAuto" style="margin-top:8px">
						<label><input type="checkbox" name="autoAssignOnPublish" value="1" {if $autoAssignOnPublish}checked="checked"{/if}> {translate key="plugins.generic.articleNumber.numbering.auto"}</label>
						<div class="pkp_help_text"><span id="anpAutoPages">{translate key="plugins.generic.articleNumber.numbering.auto.help.pages"} </span>{translate key="plugins.generic.articleNumber.numbering.auto.help"}</div>
					</div>
				</div>
				<script type="text/javascript">
				{literal}
					$(function() {
						var $box = $('#anpNumbering'), timer = null;
						var previewUrl = '{/literal}{$anpPreviewUrl}{literal}';
						function method() { return $box.find('input[name=numberingMethod]:checked').val(); }
						function sync() {
							var m = method();
							$box.find('.anpSub[data-for]').each(function() { $(this).toggle($(this).attr('data-for') === m); });
							$box.find('.anpSub[data-for-methods]').each(function() { $(this).toggle((' ' + $(this).attr('data-for-methods') + ' ').indexOf(' ' + m + ' ') > -1); });
							$('#anpAuto').toggle(m !== 'manual');
							$('#anpManualNote').toggle(m === 'manual');
						}
						function preview() {
							clearTimeout(timer);
							timer = setTimeout(function() {
								$.getJSON(previewUrl, $box.find('input,select').serialize(), function(d) {
									$.each(d.examples || {}, function(k, v) { $box.find('.anpExample[data-method=' + k + ']').text(v || '\u2013'); });
								});
							}, 350);
						}
						$box.on('change input', 'input,select', function() { sync(); preview(); });
						// The format is stored with fixed codes, but the editor only ever sees (and clicks) readable parts such as [Year (2026)].
						var parts = [];
						$box.find('.anpToken').each(function() { parts.push({code: $(this).attr('data-token'), label: '[' + $.trim($(this).text()) + ']'}); });
						function toView(s) { $.each(parts, function(_, p) { s = s.split(p.code).join(p.label); }); return s; }
						function toCode(s) { $.each(parts, function(_, p) { s = s.split(p.label).join(p.code); }); return s; }
						var view = document.getElementById('anpFormatView'), store = document.getElementById('numberCustomFormat');
						view.value = toView(store.value);
						$(view).on('input', function() { store.value = toCode(view.value); });
						$box.on('click', '.anpToken', function(e) {
							e.preventDefault();
							var t = '[' + $.trim($(this).text()) + ']', a = view.selectionStart, b = view.selectionEnd;
							if (a === null || a === undefined) { a = b = view.value.length; }
							view.value = view.value.slice(0, a) + t + view.value.slice(b);
							view.focus(); view.setSelectionRange(a + t.length, a + t.length);
							$(view).trigger('input');
						});
						// the sentence about a number written in Pages only makes sense while that option is on
						function syncPages() { $('#anpAutoPages').toggle($('#deriveNumberOnPublish').is(':checked')); }
						$('#articleNumberSettings').on('change', '#deriveNumberOnPublish', syncPages);
						syncPages();
						sync();
					});
				{/literal}
				</script>
			{/fbvFormSection}
			{fbvFormSection list=true class="anpTight"}
				{fbvElement
					type="checkbox"
					id="deriveNumberOnPublish"
					value="1"
					checked=$deriveNumberOnPublish
					label="plugins.generic.articleNumber.settings.deriveOnPublish"
				}
			{/fbvFormSection}
			{fbvFormSection}
				<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.settings.deriveOnPublish.description"}</p>
			{/fbvFormSection}
			{fbvFormSection list=true class="anpTight"}
				{fbvElement
					type="checkbox"
					id="showArticleNumberInDetails"
					value="1"
					checked=$showArticleNumberInDetails
					label="plugins.generic.articleNumber.settings.showInDetails"
				}
			{/fbvFormSection}
			{fbvFormSection}
				<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.settings.showInDetails.description"}</p>
				{if $themeShowsArticleNumber}
					<p class="pkp_help_text"><strong>{translate key="plugins.generic.articleNumber.settings.showInDetails.themeNote"}</strong></p>
				{/if}
			{/fbvFormSection}
			{fbvFormSection list=true class="anpTight"}
				{fbvElement
					type="checkbox"
					id="showArticleNumberInToc"
					value="1"
					checked=$showArticleNumberInToc
					label="plugins.generic.articleNumber.settings.showInToc"
				}
			{/fbvFormSection}
			{fbvFormSection}
				<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.settings.showInToc.description"}</p>
			{/fbvFormSection}


				{fbvFormSection list=true class="anpTight" label="plugins.generic.articleNumber.settings.uniqueness"}
				{fbvElement type="radio" id="uniqueness-journal" name="workNumberUniquenessScope" value="journal" checked=$workNumberUniquenessScope|compare:"journal" label="plugins.generic.articleNumber.settings.uniqueness.journal"}
				{fbvElement type="radio" id="uniqueness-issue" name="workNumberUniquenessScope" value="issue" checked=$workNumberUniquenessScope|compare:"issue" label="plugins.generic.articleNumber.settings.uniqueness.issue"}
			{/fbvFormSection}
			{fbvFormSection}
				<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.settings.uniqueness.description"}</p>
			{/fbvFormSection}
		{/fbvFormArea}

		{if $enableWorkNumber}
			<h3>{translate key="plugins.generic.articleNumber.migrate.title"}</h3>

			{fbvFormArea id="articleNumberMigrateArea"}
				{fbvFormSection}
					<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.migrate.intro"}</p>
				{/fbvFormSection}
				{fbvFormSection}
					{fbvElement
						type="text"
						id="workNumberMigrationThreshold"
						value=$workNumberMigrationThreshold
						label="plugins.generic.articleNumber.migrate.threshold.label"
					}
					<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.migrate.threshold.description"}</p>
				{/fbvFormSection}
				{fbvFormSection}
					<button type="button" class="pkp_button" id="anpMigrateScan">{translate key="plugins.generic.articleNumber.migrate.scan"}</button>
					<button type="button" class="pkp_button" id="anpMigrateApply" disabled="disabled">{translate key="plugins.generic.articleNumber.migrate.apply"}</button>
					<button type="button" class="pkp_button" id="anpMigrateRollback">{translate key="plugins.generic.articleNumber.migrate.rollback"}</button>
				{/fbvFormSection}
				{fbvFormSection}
					<div id="anpMigrateResult" aria-live="polite" style="white-space:pre-line"></div>
				{/fbvFormSection}
			{/fbvFormArea}
		{else}
			{fbvFormArea id="articleNumberMigrateHintArea"}
				{fbvFormSection}
					<p class="pkp_help_text">{translate key="plugins.generic.articleNumber.migrate.enableFirst"}</p>
				{/fbvFormSection}
			{/fbvFormArea}
		{/if}

		{fbvFormButtons submitText="common.save"}
	</div>
</form>

{if $enableWorkNumber}
<script type="text/javascript">
	window.ANP_MIG = {ldelim}
		scanUrl: "{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="migrateScan" escape=false}",
		applyUrl: "{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="migrateApply" escape=false}",
		rollbackUrl: "{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="migrateRollback" escape=false}",
		s: {ldelim}
			scanning: "{translate key="plugins.generic.articleNumber.migrate.scanning"}",
			applying: "{translate key="plugins.generic.articleNumber.migrate.applying"}",
			rolling: "{translate key="plugins.generic.articleNumber.migrate.rolling"}",
			summary: "{translate key="plugins.generic.articleNumber.migrate.scan.summary"}",
			none: "{translate key="plugins.generic.articleNumber.migrate.scan.none"}",
				articles: "{translate key="plugins.generic.articleNumber.migrate.scan.articles"}",
				versions: "{translate key="plugins.generic.articleNumber.migrate.scan.versions"}",
				unpublished: "{translate key="plugins.generic.articleNumber.migrate.scan.unpublished"}",
				manualTitle: "{translate key="plugins.generic.articleNumber.migrate.manual.title"}",
				colId: "{translate key="plugins.generic.articleNumber.migrate.manual.col.id"}",
				colIssue: "{translate key="plugins.generic.articleNumber.migrate.manual.col.issue"}",
				colTitle: "{translate key="plugins.generic.articleNumber.migrate.manual.col.title"}",
				colPages: "{translate key="plugins.generic.articleNumber.migrate.manual.col.pages"}",
				colReason: "{translate key="plugins.generic.articleNumber.migrate.manual.col.reason"}",
				reason: {ldelim}
					number: "{translate key="plugins.generic.articleNumber.migrate.reason.number"}",
					roman: "{translate key="plugins.generic.articleNumber.migrate.reason.roman"}",
					text: "{translate key="plugins.generic.articleNumber.migrate.reason.text"}",
					mixed: "{translate key="plugins.generic.articleNumber.migrate.reason.mixed"}",
					other: "{translate key="plugins.generic.articleNumber.migrate.reason.other"}",
					duplicate: "{translate key="plugins.generic.articleNumber.migrate.reason.duplicate"}"
				{rdelim},
				csv: "{translate key="plugins.generic.articleNumber.migrate.csv"}",
				csvHint: "{translate key="plugins.generic.articleNumber.migrate.csv.hint"}",
			ready: "{translate key="plugins.generic.articleNumber.migrate.scan.ready"}",
			locked: "{translate key="plugins.generic.articleNumber.migrate.scan.locked"}",
			applyConfirm: "{translate key="plugins.generic.articleNumber.migrate.apply.confirm"}",
			applyDone: "{translate key="plugins.generic.articleNumber.migrate.apply.done"}",
			stale: "{translate key="plugins.generic.articleNumber.migrate.apply.stale"}",
			nothing: "{translate key="plugins.generic.articleNumber.migrate.apply.nothing"}",
			aborted: "{translate key="plugins.generic.articleNumber.migrate.apply.aborted"}",
			rollbackConfirm: "{translate key="plugins.generic.articleNumber.migrate.rollback.confirm"}",
			rollbackDone: "{translate key="plugins.generic.articleNumber.migrate.rollback.done"}",
			examples: "{translate key="plugins.generic.articleNumber.migrate.examples"}",
			error: "{translate key="plugins.generic.articleNumber.migrate.error"}",
			sampleConvert: "{translate key="plugins.generic.articleNumber.migrate.sample.convert"}",
			sampleRemoved: "{translate key="plugins.generic.articleNumber.migrate.sample.removed"}",
			plainTitle: "{translate key="plugins.generic.articleNumber.migrate.plain.title"}",
			plainAll: "{translate key="plugins.generic.articleNumber.migrate.plain.all"}",
			plainCol: "{translate key="plugins.generic.articleNumber.migrate.plain.col"}",
			plainHint: "{translate key="plugins.generic.articleNumber.migrate.plain.hint"}",
			oldTitle: "{translate key="plugins.generic.articleNumber.migrate.old.title"}",
			oldIntro: "{translate key="plugins.generic.articleNumber.migrate.old.intro"}",
			oldList: "{translate key="plugins.generic.articleNumber.migrate.old.list"}",
			oldColDate: "{translate key="plugins.generic.articleNumber.migrate.old.col.date"}",
			oldColNumber: "{translate key="plugins.generic.articleNumber.migrate.old.col.number"}",
			oldRandom: "{translate key="plugins.generic.articleNumber.migrate.old.random"}",
			oldManual: "{translate key="plugins.generic.articleNumber.migrate.old.manual"}",
			oldApply: "{translate key="plugins.generic.articleNumber.migrate.old.apply"}",
			oldConfirm: "{translate key="plugins.generic.articleNumber.migrate.old.confirm"}",
			oldDone: "{translate key="plugins.generic.articleNumber.migrate.old.done"}",
			oldStale: "{translate key="plugins.generic.articleNumber.migrate.old.stale"}",
			oldUnsaved: "{translate key="plugins.generic.articleNumber.migrate.old.saveFirst"}",
			oldNone: "{translate key="plugins.generic.articleNumber.migrate.old.none"}",
			continueText: "{translate key="plugins.generic.articleNumber.migrate.continue.text"}",
			continueButton: "{translate key="plugins.generic.articleNumber.migrate.continue.button"}",
			continueDone: "{translate key="plugins.generic.articleNumber.migrate.continue.done"}",
			err: {ldelim}
				manual: "{translate key="plugins.generic.articleNumber.assign.error.manual"}",
				idTaken: "{translate key="plugins.generic.articleNumber.assign.error.idTaken"}",
				randomFull: "{translate key="plugins.generic.articleNumber.assign.error.randomFull"}",
				needIssue: "{translate key="plugins.generic.articleNumber.assign.error.needIssue"}",
				customTaken: "{translate key="plugins.generic.articleNumber.assign.error.customTaken"}"
			{rdelim}
		{rdelim}
	{rdelim};
</script>
<script type="text/javascript">
{literal}
	$(function() {
		var cfg = window.ANP_MIG, s = cfg.s;
		var $result = $('#anpMigrateResult'),
			$apply = $('#anpMigrateApply'),
			lastSig = null, lastCount = 0, lastScan = null;

		function csrf() { try { return pkp.currentUser.csrfToken; } catch (e) { return ''; } }
		function esc(x) { return $('<div>').text(x == null ? '' : String(x)).html(); }
		function fill(t, map) { return t.replace(/%(\w+)%/g, function(m, k) { return (k in map) ? map[k] : m; }); }
		function sampleLine(x) {
			if (!x) return '';
			if (x.removed !== undefined) return fill(s.sampleRemoved, {id: x.id, removed: x.removed});
			if (x.value !== undefined) return fill(s.sampleConvert, {id: x.id, pages: x.pages, value: x.value});
			return '';
		}
		function samplesHtml(arr) {
			if (!arr || !arr.length) return '';
			var out = '<br>' + esc(s.examples) + '<ul>';
			for (var i = 0; i < arr.length && i < 25; i++) out += '<li>' + esc(sampleLine(arr[i])) + '</li>';
			return out + '</ul>';
		}
		function setResult(h) { $result.html(h); }
		function tableHtml(title, rows, withBox) {
			var out = '<div class="anpManual"><strong>' + esc(title) + '</strong>'
				+ '<div style="overflow-x:auto;max-width:100%"><table class="pkpTable" style="width:100%;margin:6px 0;border-collapse:collapse;white-space:normal;font-size:12px"><thead><tr>'
				+ (withBox ? '<th align="left">' + esc(s.plainCol) + '</th>' : '')
				+ '<th align="left">' + esc(s.colId) + '</th><th align="left">' + esc(s.colIssue) + '</th><th align="left">' + esc(s.colTitle) + '</th><th align="left">' + esc(s.colPages) + '</th>'
				+ (withBox ? '' : '<th align="left">' + esc(s.colReason) + '</th>') + '</tr></thead><tbody>';
			for (var i = 0; i < rows.length; i++) {
				var r = rows[i];
				out += '<tr>' + (withBox ? '<td><input type="checkbox" class="anpPlain" value="' + esc(r.id) + '"></td>' : '')
					+ '<td>' + esc(r.id) + '</td><td>' + esc(r.issue) + '</td><td>' + esc(r.title) + '</td><td><code>' + esc(r.pages) + '</code></td>'
					+ (withBox ? '' : '<td>' + esc(fill(s.reason[r.reason] || s.reason.other, {id: r.other || ''})) + '</td>') + '</tr>';
			}
			return out + '</tbody></table></div></div>';
		}
		function manualHtml(rows) {
			if (!rows || !rows.length) return '';
			var plain = [], other = [], out = '';
			for (var i = 0; i < rows.length; i++) (rows[i].plain ? plain : other).push(rows[i]);
			if (other.length) out += tableHtml(fill(s.manualTitle, {m: other.length}), other, false);
			if (plain.length) {
				out += '<div class="anpPlainBox" style="margin-top:8px"><strong>' + esc(s.plainTitle) + '</strong><br>'
					+ '<label><input type="checkbox" id="anpPlainAll"> ' + esc(s.plainAll) + '</label> <span class="pkp_help_text">' + esc(s.plainHint) + '</span></div>'
					+ tableHtml('', plain, true);
			}
			return out;
		}
		function countsHtml(p) {
			var st = p.stats || {}, out = '';
			if (st.articles) {
				out += esc(fill(s.articles, {a: st.articles, p: st.published, o: st.other}));
				if (st.versions > st.articles) out += ' ' + esc(fill(s.versions, {v: st.versions}));
				if (p.counts && p.counts.unpublished) out += ' ' + esc(fill(s.unpublished, {u: p.counts.unpublished}));
				out += '<br>';
			}
			return out;
		}
		function csvHtml(p) {
			if (!p.csvUrl) return '';
			return '<br><a class="pkp_button" href="' + esc(p.csvUrl) + '" target="_blank" rel="noopener">' + esc(s.csv) + '</a> <span class="pkp_help_text">' + esc(s.csvHint) + '</span>';
		}
		function continueHtml(p) {
			if (!p.continuation) return '';
			return '<div style="margin:10px 0;padding:8px;border:1px solid #ddd;border-radius:3px"><span>' + esc(fill(s.continueText, {last: p.continuation.last, next: p.continuation.next}))
				+ '</span> <button type="button" class="pkp_button" id="anpContinueBtn">' + esc(s.continueButton) + '</button><span id="anpContinueDone" class="pkp_help_text" style="margin-left:8px"></span></div>';
		}
		function oldHtml(p) {
			if (!p.oldCount) return '';
			return '<details id="anpOld" style="margin-top:10px"><summary><strong>' + esc(s.oldTitle) + ' (' + esc(p.oldCount) + ')</strong></summary><div style="margin-top:6px">'
				+ esc(fill(s.oldIntro, {n: p.oldCount})) + '<br><button type="button" class="pkp_button" id="anpOldList" style="margin-top:6px">' + esc(s.oldList) + '</button>'
				+ '<div id="anpOldBody" aria-live="polite" style="margin-top:6px"></div></div></details>';
		}
		function checkedPlain() { var ids = []; $result.find('.anpPlain:checked').each(function() { ids.push(this.value); }); return ids; }
		function refreshApply() { $apply.prop('disabled', !(lastSig && (lastCount > 0 || checkedPlain().length > 0))); }
		function lockApply() { lastSig = null; $apply.prop('disabled', true); }

		function post(url, data, cb) {
			$.post(url, data, function(r) {
				if (!r || r.status === false) { setResult(esc((r && r.content) || s.error)); return; }
				var p; try { p = JSON.parse(r.content); } catch (e) { setResult(esc(s.error)); return; }
				cb(p);
			}, 'json').fail(function() { setResult(esc(s.error)); });
		}

		$('#anpMigrateScan').click(function() {
			setResult(esc(s.scanning));
			lockApply();
			post(cfg.scanUrl, {}, function(p) {
				lastScan = p;
				var c = p.counts || {};
				var head = fill(s.summary, {d: p.candidateCount, m: c.manual || 0, r: c.realpage || 0, h: c.hasWorkNumber || 0, dup: c.duplicate || 0});
				// The values that need a person to decide come first, in full.
				var top = manualHtml(p.manual) + countsHtml(p);
				var tail = continueHtml(p) + oldHtml(p);
				var body = top + esc(head) + samplesHtml(p.samples && p.samples.derive) + csvHtml(p);
				if (p.candidateCount === 0 && !p.plainCount) {
					lockApply();
					setResult(top + esc(s.none) + csvHtml(p) + tail);
				} else if (p.applyAllowed) {
					lastSig = p.signature; lastCount = p.candidateCount;
					setResult(body + '<br><strong>' + esc(s.ready) + '</strong>' + tail);
					refreshApply();
				} else {
					lockApply();
					setResult(body + '<br><strong>' + esc(fill(s.locked, {n: p.candidateCount, t: p.threshold})) + '</strong><br><code>' + esc(p.cliCommand) + '</code>' + tail);
				}
				// Bring the result (manual-check list first) into view.
				try { $result[0].scrollIntoView({block: 'start'}); } catch (e) {}
			});
		});

		$result.on('change', '.anpPlain', refreshApply);
		$result.on('change', '#anpPlainAll', function() { $result.find('.anpPlain').prop('checked', this.checked); refreshApply(); });

		$apply.click(function() {
			if (!lastSig) return;
			var ids = checkedPlain();
			if (!window.confirm(fill(s.applyConfirm, {n: lastCount + ids.length}))) return;
			setResult(esc(s.applying));
			post(cfg.applyUrl, {csrfToken: csrf(), signature: lastSig, plainIds: ids.join(',')}, function(p) {
				lockApply(); // a fresh Scan is required before another Apply
				if (p.error === 'stale') setResult(esc(s.stale));
				else if (p.error === 'nothing') setResult(esc(s.nothing));
				else if (p.error === 'aborted') setResult(esc(fill(s.aborted, {id: p.abortPubId})));
				else if (p.error === 'locked') setResult(esc(fill(s.locked, {n: p.liveCount, t: p.threshold})));
				else setResult(esc(fill(s.applyDone, {n: p.appliedCount})) + samplesHtml(p.samples && p.samples.derive));
			});
		});

		$('#anpMigrateRollback').click(function() {
			if (!window.confirm(s.rollbackConfirm)) return;
			setResult(esc(s.rolling));
			lockApply();
			post(cfg.rollbackUrl, {csrfToken: csrf()}, function(p) {
				setResult(esc(fill(s.rollbackDone, {n: p.removedCount})) + samplesHtml(p.samples && p.samples.derive));
			});
		});

		// "Carry on this way": fills in the numbering questions above; nothing is saved until the person saves.
		$result.on('click', '#anpContinueBtn', function() {
			var c = lastScan && lastScan.continuation ? lastScan.continuation.config : null;
			if (!c) return;
			var $f = $('#anpNumbering');
			$f.find('input[name=numberingMethod][value=' + c.method + ']').prop('checked', true);
			$('#numberPrefix').val(c.prefix);
			// the digits found in the journal's numbers may be none of the listed choices: add them
			function setSel(sel, v) {
				var $s = $(sel), val = String(v);
				if (!$s.find('option').filter(function() { return this.value === val; }).length) $s.append($('<option>').val(val).text(val));
				$s.val(val);
			}
			if (c.method === 'yearSeq') {
				setSel('#numberYearWidth', c.yearSeqWidth);
			} else {
				setSel('#numberContWidth', c.contWidth);
				$('#numberContStart').val(String(c.contStart));
			}
			$f.find('input[name=numberingMethod]:checked').trigger('change');
			$('#anpContinueDone').text(s.continueDone);
			try { $f[0].scrollIntoView({block: 'start'}); } catch (e) {}
		});

		// Older articles that have no number at all: list first, then confirm.
		$result.on('click', '#anpOldList', function() {
			var $b = $('#anpOldBody');
			if (!lastScan) return;
			$b.text(s.scanning);
			// the window's own numbering choices go along, so the list can refuse while they are not saved
			$.post(lastScan.oldListUrl, $('#anpNumbering').find('input,select').serialize(), function(r) {
				var p; try { p = JSON.parse(r.content); } catch (e) { $b.text(s.error); return; }
				if (p.error === 'unsaved') { $b.text(s.oldUnsaved); return; }
				if (p.error === 'manual') { $b.text(s.oldManual); return; }
				var rows = p.rows || [], n = 0, out = '';
				if (!rows.length) { $b.text(s.oldNone); return; }
				if (p.random) out += '<p class="pkp_help_text">' + esc(s.oldRandom) + '</p>';
				out += '<div style="overflow:auto;max-height:260px"><table class="pkpTable" style="width:100%;border-collapse:collapse;white-space:normal;font-size:12px"><thead><tr><th align="left">' + esc(s.colId) + '</th><th align="left">' + esc(s.colIssue) + '</th><th align="left">' + esc(s.colTitle) + '</th><th align="left">' + esc(s.oldColDate) + '</th><th align="left">' + esc(s.oldColNumber) + '</th></tr></thead><tbody>';
				for (var i = 0; i < rows.length; i++) {
					var x = rows[i];
					if (x.number) n++;
					out += '<tr><td>' + esc(x.id) + '</td><td>' + esc(x.issue) + '</td><td>' + esc(x.title) + '</td><td>' + esc(x.date) + '</td><td>' + (x.number ? '<code>' + esc(x.number) + '</code>' : esc(s.err[x.error] || '')) + '</td></tr>';
				}
				out += '</tbody></table></div><button type="button" class="pkp_button" id="anpOldApply" style="margin-top:6px">' + esc(s.oldApply) + '</button>';
				$b.html(out);
				$('#anpOldApply').data('sig', p.signature).data('url', p.applyUrl).data('n', n);
			}, 'json').fail(function() { $b.text(s.error); });
		});
		$result.on('click', '#anpOldApply', function() {
			var $btn = $(this), $b = $('#anpOldBody'), url = $btn.data('url'), sig = $btn.data('sig'), n = $btn.data('n');
			if (!window.confirm(fill(s.oldConfirm, {n: n}))) return;
			$b.text(s.applying);
			$.post(url, $.param({csrfToken: csrf(), signature: sig}) + '&' + $('#anpNumbering').find('input,select').serialize(), function(r) {
				var p; try { p = JSON.parse(r.content); } catch (e) { $b.text(s.error); return; }
				if (p.error === 'unsaved') { $b.text(s.oldUnsaved); return; }
				if (p.error === 'stale') { $b.text(s.oldStale); return; }
				if (p.error === 'manual') { $b.text(s.oldManual); return; }
				var out = '<strong>' + esc(fill(s.oldDone, {n: p.written, s: p.skipped})) + '</strong><ul>';
				var arr = p.samples || [];
				for (var i = 0; i < arr.length; i++) out += '<li>' + esc(arr[i].id) + ': <code>' + esc(arr[i].value) + '</code></li>';
				$b.html(out + '</ul>');
			}, 'json').fail(function() { $b.text(s.error); });
		});
	});
{/literal}
</script>
{/if}
