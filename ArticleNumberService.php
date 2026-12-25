<?php
/**
 * @file ArticleNumberService.php
 *
 * Article Number Plugin for OJS — single source of truth for the plugin's data
 * logic: the uniqueness check, the page→article-number classification, and the
 * migration (derive / rollback) engine. The plugin hook callbacks, the CLI
 * migration tool and the settings-panel migration handler all delegate here, so
 * each rule has exactly one implementation.
 *
 * Rules that always hold:
 *   - Only `workNumber` (+ a `workNumberDerived` marker) is ever written; the
 *     core `pages` field is READ ONLY in every path.
 *   - apply performs a per-record pages-immutability self-check and aborts the
 *     run if `pages` ever changed.
 *   - rollback removes ONLY values this engine itself marked as derived.
 *   - Uniqueness defaults to journal scope and always excludes the article's own
 *     submission (all of its versions).
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\articleNumber;

use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArticleNumberService
{
    /** PKP-aligned stored data key. Mirrors ArticleNumberPlugin::PROP_WORK_NUMBER. */
    const PROP_WORK_NUMBER = 'workNumber';

    /** Marker proving the migration engine derived a value (enables precise rollback). */
    const SETTING_DERIVED = 'workNumberDerived';

    /** Per-journal uniqueness scope setting name. Mirrors the plugin constant. */
    const SETTING_UNIQUENESS_SCOPE = 'workNumberUniquenessScope';

    /** Per-category sample cap in migration reports (preserves prior output). */
    const SAMPLE_LIMIT = 25;

    /** @var object|null Owning plugin, for per-journal setting reads (optional — the
     *  migration engine never needs it; only getUniquenessScope does). */
    private $plugin;

    public function __construct($plugin = null)
    {
        $this->plugin = $plugin;
    }

    // ------------------------------------------------------------------ //
    //  Issue assignment (differs between OJS 3.4 and 3.5)                //
    // ------------------------------------------------------------------ //

    /** @var bool|null Cached answer of issueIdIsColumn(). */
    private static $issueIdColumn = null;

    /**
     * Whether a publication's issue is stored in the `publications.issue_id`
     * column (OJS 3.5) rather than as a `publication_settings` row (OJS 3.4).
     * Detected from the live database, never from a version number.
     *
     * @return bool
     */
    public static function issueIdIsColumn()
    {
        if (self::$issueIdColumn === null) {
            self::$issueIdColumn = Schema::hasColumn('publications', 'issue_id');
        }
        return self::$issueIdColumn;
    }

    /**
     * All publication ids assigned to an issue.
     *
     * @param int $issueId
     * @return int[]
     */
    public function getIssuePublicationIds($issueId)
    {
        $query = self::issueIdIsColumn()
            ? DB::table('publications')->where('issue_id', (int) $issueId)->pluck('publication_id')
            : DB::table('publication_settings')
                ->where('setting_name', 'issueId')
                ->where('setting_value', (string) $issueId)
                ->where('locale', '')
                ->pluck('publication_id');
        return $query->map(fn ($id) => (int) $id)->all();
    }

    // ------------------------------------------------------------------ //
    //  Uniqueness                                                        //
    // ------------------------------------------------------------------ //

    /**
     * Resolve the per-journal uniqueness scope ('journal' default, or 'issue').
     * Falls back to 'journal' when no plugin is available. The migration engine
     * uses it, so every caller (settings panel and CLI) passes the plugin.
     *
     * @param int $contextId
     * @return string
     */
    public function getUniquenessScope($contextId)
    {
        $scope = $this->plugin ? $this->plugin->getSetting($contextId, self::SETTING_UNIQUENESS_SCOPE) : null;
        return ($scope === 'issue') ? 'issue' : 'journal';
    }

    /**
     * Single source of truth: is $value already used as a workNumber by a
     * DIFFERENT submission, within the configured scope? Exact (trimmed) string
     * match; empty value is never a collision. Excludes all publications of
     * $excludeSubmissionId (so an article's own value, across its versions, never
     * self-collides).
     *
     * @param int    $contextId
     * @param string $value
     * @param int    $excludeSubmissionId
     * @param string $scope 'journal' | 'issue'
     * @param mixed  $issueId required for 'issue' scope
     * @return bool
     */
    public function isWorkNumberTaken($contextId, $value, $excludeSubmissionId, $scope, $issueId = null)
    {
        return $this->findWorkNumberCollision($contextId, $value, $excludeSubmissionId, $scope, $issueId) !== null;
    }

    /**
     * Like isWorkNumberTaken(), but returns the colliding publication id (or null).
     * Used by the uniqueness gate, publish-time derivation and the migration
     * engine.
     *
     * @return int|null
     */
    public function findWorkNumberCollision($contextId, $value, $excludeSubmissionId, $scope, $issueId = null)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if ($scope === 'issue') {
            if (empty($issueId)) {
                return null; // not assigned to an issue yet → cannot issue-collide
            }
            if (self::issueIdIsColumn()) {
                // OJS 3.5: the issue is the `publications.issue_id` column.
                $sql = "SELECT wn.publication_id AS hit
                        FROM publication_settings wn
                        JOIN publications p ON p.publication_id = wn.publication_id
                        WHERE wn.setting_name = ? AND wn.locale = '' AND wn.setting_value = ?
                          AND p.issue_id = ?
                          AND p.submission_id <> ?
                        LIMIT 1";
                $params = array(self::PROP_WORK_NUMBER, $value, (int) $issueId, (int) $excludeSubmissionId);
            } else {
                // OJS 3.4: the issue is a `publication_settings` row named issueId.
                $sql = "SELECT wn.publication_id AS hit
                        FROM publication_settings wn
                        JOIN publication_settings iss ON iss.publication_id = wn.publication_id
                             AND iss.setting_name = 'issueId' AND iss.setting_value = ?
                        JOIN publications p ON p.publication_id = wn.publication_id
                        WHERE wn.setting_name = ? AND wn.locale = '' AND wn.setting_value = ?
                          AND p.submission_id <> ?
                        LIMIT 1";
                $params = array((string) $issueId, self::PROP_WORK_NUMBER, $value, (int) $excludeSubmissionId);
            }
        } else {
            $sql = "SELECT wn.publication_id AS hit
                    FROM publication_settings wn
                    JOIN publications p ON p.publication_id = wn.publication_id
                    JOIN submissions s ON s.submission_id = p.submission_id
                    WHERE wn.setting_name = ? AND wn.locale = '' AND wn.setting_value = ?
                      AND s.context_id = ?
                      AND p.submission_id <> ?
                    LIMIT 1";
            $params = array(self::PROP_WORK_NUMBER, $value, (int) $contextId, (int) $excludeSubmissionId);
        }

        $rows = DB::select($sql, $params);
        return $rows ? (int) $rows[0]->hit : null;
    }

    // ------------------------------------------------------------------ //
    //  Page classification                                               //
    // ------------------------------------------------------------------ //

    /**
     * Classify a raw `pages` value.
     * @return string one of: derive | manual | realpage | empty
     */
    public static function classifyPages($pages)
    {
        $p = trim((string) $pages);
        if ($p === '') return 'empty';

        // Genuine page range(s): "245-260", "pp. 245-260", "12-15, 30-31".
        // These are real printed pages — never an auto candidate.
        if (preg_match('/^(pp?\.?\s*)?\d+\s*[-\x{2013}\x{2014}]\s*\d+(\s*[,;]\s*\d+(\s*[-\x{2013}\x{2014}]\s*\d+)?)*$/u', $p)) {
            return 'realpage';
        }

        // Roman-numeral page ranges of a printed front matter: "I-VIII", "II-XV".
        // Also genuine pages, so they are skipped, not listed for review.
        if (preg_match('/^(pp?\.?\s*)?[IVXLCDM]+\s*[-\x{2013}\x{2014}]\s*[IVXLCDM]+$/iu', $p)) {
            return 'realpage';
        }

        // Confident article-number stand-ins:
        if (preg_match('/^e\d+$/i', $p)) return 'derive';                 // e0231470
        if (preg_match('/^[A-Za-z]\d+\.\d+$/', $p)) return 'derive';      // P2.16
        if (preg_match('/^[A-Za-z]{1,3}\d{2,}$/', $p)) return 'derive';   // A12, e123, ID45
        if (preg_match('/^\d{6,}$/', $p)) return 'derive';               // 051101 (long zero-padded)

        // Everything else (a bare short number that might be a real single
        // page, roman numerals, odd punctuation, etc.) is ambiguous → a human
        // must decide. The tool never auto-derives these.
        return 'manual';
    }

    /**
     * Why a value classified as 'manual' needs a human decision. Returns a short
     * code the screens translate: number | roman | text | mixed | other.
     *
     * @param string $pages
     * @return string
     */
    public static function manualReason($pages)
    {
        $p = trim((string) $pages);
        if (preg_match('/^\d+$/', $p)) return 'number';             // short bare number: maybe a real single page
        if (preg_match('/^[IVXLCDM]+$/i', $p)) return 'roman';      // single roman numeral / letters only
        if (!preg_match('/\d/', $p)) return 'text';                 // words such as "Editorial"
        if (preg_match('/[A-Za-z]/', $p)) return 'mixed';           // letters + digits + punctuation: "e714-0", "e-762"
        return 'other';
    }

    // ------------------------------------------------------------------ //
    //  Derivation at publication time                                    //
    // ------------------------------------------------------------------ //

    /**
     * The number to write when an article is published or scheduled with no
     * Article Number: the Pages value, when it passes the same "derive" rule the
     * Scan uses (never a real page range or an unclear value). Returns null when
     * the Pages value is not an article number. `duplicateOf` is the publication
     * that already uses the value within the journal's uniqueness scope; the
     * caller must NOT write the value when it is set.
     *
     * @param int    $contextId
     * @param int    $submissionId
     * @param string $pages
     * @param mixed  $issueId used when uniqueness is per issue
     * @return array|null {value:string, duplicateOf:int|null}
     */
    public function deriveOnPublish($contextId, $submissionId, $pages, $issueId = null)
    {
        if (self::classifyPages($pages) !== 'derive') {
            return null;
        }
        $value = trim((string) $pages);
        return array(
            'value' => $value,
            'duplicateOf' => $this->findWorkNumberCollision($contextId, $value, (int) $submissionId, $this->getUniquenessScope($contextId), $issueId),
        );
    }

    /**
     * Submission id of a publication (the number editors see in OJS lists).
     *
     * @param int $pubId
     * @return int
     */
    public function submissionIdOf($pubId)
    {
        return (int) DB::table('publications')
            ->where('publication_id', (int) $pubId)->value('submission_id');
    }

    /**
     * Mark a publication's Article Number as derived by this plugin, so Undo can
     * remove it (a number typed by hand never carries the marker).
     *
     * @param int $pubId
     */
    public function markDerived($pubId)
    {
        $this->setRawSetting($pubId, self::SETTING_DERIVED, '1');
    }

    // ------------------------------------------------------------------ //
    //  Migration engine                                                  //
    // ------------------------------------------------------------------ //

    /**
     * Process ONE journal in the given mode and return a structured result.
     * This is the exact per-journal loop the CLI tool used to inline; the CLI
     * and the settings panel both format these structured results themselves.
     *
     *   dry-run   classify + count + sample; writes NOTHING.
     *   apply     additionally derive workNumber (+ marker) for confident
     *             candidates, with a per-record pages self-check. Idempotent.
     *   rollback  remove ONLY the workNumbers this engine derived.
     *
     * On an apply self-check failure the method returns immediately with
     * aborted=true and abortPubId set; the caller surfaces the abort and stops.
     *
     * @param int    $contextId
     * @param string $mode 'dry-run' | 'apply' | 'rollback'
     * @return array {counts:array, samples:array, records:array, stats:array,
     *               aborted:bool, abortPubId:int|null, signature:string} —
     *               `records` has one row per article (dry-run/apply only), `stats`
     *               the article / version counts; `signature` is an md5 of the full candidate
     *               set ("pubId:value" for every derive candidate), used by the
     *               panel to detect data changes between Scan and Apply.
     */
    public function processJournal($contextId, $mode, $options = array())
    {
        $counts = array('derive' => 0, 'manual' => 0, 'plain' => 0, 'plainApplied' => 0, 'realpage' => 0, 'empty' => 0, 'hasWorkNumber' => 0, 'changed' => 0, 'duplicate' => 0, 'unpublished' => 0);
        // Plain numbers ('7', '12') the person approved as Article Numbers (publication ids).
        $plainIds = array_map('intval', isset($options['plainIds']) ? (array) $options['plainIds'] : array());
        // Published articles with neither Pages nor an Article Number.
        $old = array();
        $samples = array('derive' => array(), 'manual' => array(), 'duplicate' => array());
        // Articles whose Pages value looks like an article number.
        $candidates = array();
        $scope = $this->getUniquenessScope($contextId);
        // Identity of the full candidate set (every candidate, not just sampled),
        // for the panel's "did the data change since Scan?" staleness check.
        $sigParts = array();
        // One row per article (its current publication) for the full report / CSV.
        $records = array();
        $issueLabels = array();
        $stats = array('articles' => 0, 'published' => 0, 'other' => 0, 'versions' => 0);
        if ($mode !== 'rollback') {
            $stats['versions'] = (int) DB::table('publications AS p')
                ->join('submissions AS s', 's.submission_id', '=', 'p.submission_id')
                ->where('s.context_id', (int) $contextId)
                ->count();
        }

        $submissions = Repo::submission()->getCollector()
            ->filterByContextIds(array((int) $contextId))
            ->getMany();
        foreach ($submissions as $submission) {
            $publication = $submission->getCurrentPublication();
            if (!$publication) continue;
            $pubId = $publication->getId();
            $pages = $publication->getData('pages'); // core field, read-only here

            $existingWn = $this->getRawSetting($pubId, self::PROP_WORK_NUMBER);
            $isDerived  = $this->getRawSetting($pubId, self::SETTING_DERIVED) === '1';

            if ($mode === 'rollback') {
                // Remove ONLY values this tool derived; leave manual ones alone.
                if ($isDerived) {
                    $this->deleteRawSetting($pubId, self::PROP_WORK_NUMBER);
                    $this->deleteRawSetting($pubId, self::SETTING_DERIVED);
                    $counts['changed']++;
                    if (count($samples['derive']) < self::SAMPLE_LIMIT) $samples['derive'][] = array('id' => $pubId, 'removed' => $existingWn);
                }
                continue;
            }

            // dry-run / apply
            $stats['articles']++;
            $status = (int) $submission->getData('status');
            if ($status === 3 || $status === 5) { // published or scheduled: converted
                $stats['published']++;
            } else {
                $stats['other']++;
            }
            $record = array(
                'publicationId' => (int) $pubId,
                'submissionId' => (int) $submission->getId(),
                'status' => (int) $submission->getData('status'),
                'issue' => $this->issueLabel($publication->getData('issueId'), $issueLabels),
                'title' => (string) $publication->getLocalizedTitle(),
                'pages' => (string) $pages,
                'result' => '',
                'reason' => '',
                'duplicate' => false,
                'duplicateOf' => null,
                'articleNumber' => '',
                'plain' => false,
                'plainValue' => '',
            );

            // Only published (3) and scheduled (5) articles are converted. An article
            // still in progress (or declined) is left alone: it gets its number the
            // normal way, typed in the Issue form before publication, or from a later
            // Scan once it is published.
            if ($status !== 3 && $status !== 5) {
                $counts['unpublished']++;
                $record['result'] = 'unpublished';
                $records[] = $record;
                continue;
            }

            if ($existingWn !== null && $existingWn !== '') {
                $counts['hasWorkNumber']++;
                $record['result'] = 'numbered';
                $record['articleNumber'] = $existingWn;
                $records[] = $record;
                continue; // idempotent: never overwrite an existing Article Number
            }

            $class = self::classifyPages($pages);
            $counts[$class]++;
            $resultOf = array('derive' => 'convert', 'manual' => 'check', 'realpage' => 'skip', 'empty' => 'nopages');
            $record['result'] = $resultOf[$class];
            if ($class === 'derive') {
                $candidates[] = array(
                    'index' => count($records),
                    'pubId' => (int) $pubId,
                    'submissionId' => (int) $submission->getId(),
                    'issueId' => $publication->getData('issueId'),
                    'pages' => (string) $pages,
                    'value' => trim((string) $pages),
                );
            } elseif ($class === 'manual') {
                // Not capped: every value that needs a human decision is listed.
                $samples['manual'][] = array('id' => $pubId, 'pages' => (string) $pages);
                $record['reason'] = self::manualReason($pages);
                if ($record['reason'] === 'number') {
                    // A plain number ("7", "12"): could be a page or a number; a person decides in bulk.
                    $candidates[] = array(
                        'index' => count($records),
                        'pubId' => (int) $pubId,
                        'submissionId' => (int) $submission->getId(),
                        'issueId' => $publication->getData('issueId'),
                        'pages' => (string) $pages,
                        'value' => trim((string) $pages),
                        'plain' => true,
                    );
                }
            } elseif ($class === 'empty' && $status === 3) {
                $old[] = array(
                    'pubId' => (int) $pubId,
                    'submissionId' => (int) $submission->getId(),
                    'issueId' => $publication->getData('issueId') ? (int) $publication->getData('issueId') : null,
                    'date' => substr((string) $publication->getData('datePublished'), 0, 10),
                    'title' => $record['title'],
                    'issue' => $record['issue'],
                );
            }
            $records[] = $record;
        }

        // Candidates are decided only now, when all of them are known. A number is
        // NEVER written twice (within the journal's uniqueness scope): when another
        // article already has it, or when two candidates would claim it, a person
        // has to say which article it belongs to, so they go to the manual list.
        $claims = array();
        foreach ($candidates as $c) {
            $key = $this->claimKey($c, $scope);
            if ($key !== null) $claims[$key][] = $c['submissionId'];
        }
        foreach ($candidates as $c) {
            $value = $c['value'];
            $pubId = $c['pubId'];
            $hit = $this->findWorkNumberCollision($contextId, $value, $c['submissionId'], $scope, $c['issueId']);
            $otherId = $hit ? $this->submissionIdOf($hit) : null;
            $key = $this->claimKey($c, $scope);
            $plain = !empty($c['plain']);
            if (!$otherId && $key !== null && count($claims[$key]) > 1) {
                foreach ($claims[$key] as $sid) {
                    if ($sid !== $c['submissionId']) { $otherId = $sid; break; }
                }
            }
            if ($otherId) {
                if (!$plain) {
                    $counts['derive']--;
                    $counts['manual']++;
                }
                $counts['duplicate']++;
                $records[$c['index']]['result'] = 'check';
                $records[$c['index']]['reason'] = 'duplicate';
                $records[$c['index']]['duplicate'] = true;
                $records[$c['index']]['duplicateOf'] = $otherId;
                // Not capped: these need a human decision too.
                $samples['duplicate'][] = array('id' => $pubId, 'pages' => $c['pages'], 'other' => $otherId);
                continue;
            }
            if ($plain) {
                // Never part of the Scan signature: written only when approved one by one.
                $counts['plain']++;
                $records[$c['index']]['plain'] = true;
                $records[$c['index']]['plainValue'] = $value;
                if ($mode === 'apply' && in_array($pubId, $plainIds, true)) {
                    $this->writeDerived($pubId, $value);
                    $counts['changed']++;
                    $counts['plainApplied']++;
                }
                continue;
            }
            $records[$c['index']]['articleNumber'] = $value;
            $sigParts[] = $pubId . ':' . $value; // full-candidate-set identity
            if (count($samples['derive']) < self::SAMPLE_LIMIT) $samples['derive'][] = array('id' => $pubId, 'pages' => $c['pages'], 'value' => $value);
            if ($mode === 'apply') {
                $this->setRawSetting($pubId, self::PROP_WORK_NUMBER, $value);
                $this->setRawSetting($pubId, self::SETTING_DERIVED, '1');
                // pages-immutability self-check (cheap, per record)
                $after = $this->getRawSetting($pubId, 'pages');
                if ($after !== null && $after !== $c['pages']) {
                    return array('counts' => $counts, 'samples' => $samples, 'records' => $records, 'stats' => $stats, 'old' => $old, 'aborted' => true, 'abortPubId' => $pubId, 'signature' => md5(implode('|', $sigParts)));
                }
                $counts['changed']++;
            }
        }

        return array('counts' => $counts, 'samples' => $samples, 'records' => $records, 'stats' => $stats, 'old' => $old, 'aborted' => false, 'abortPubId' => null, 'signature' => md5(implode('|', $sigParts)));
    }

    /**
     * Key under which two migration candidates would claim the same number: the
     * value (compared without case, as the database does), plus the issue when
     * uniqueness is per issue. Null when the candidate cannot clash (per-issue
     * uniqueness, no issue assigned).
     *
     * @param array  $candidate
     * @param string $scope 'journal' | 'issue'
     * @return string|null
     */
    private function claimKey(array $candidate, $scope)
    {
        $value = function_exists('mb_strtolower') ? mb_strtolower($candidate['value'], 'UTF-8') : strtolower($candidate['value']);
        if ($scope !== 'issue') {
            return $value;
        }
        return empty($candidate['issueId']) ? null : ((int) $candidate['issueId']) . '|' . $value;
    }

    /**
     * Write an Article Number this plugin worked out, and mark it so Undo can remove it.
     *
     * @param int    $pubId
     * @param string $value
     */
    public function writeDerived($pubId, $value)
    {
        $this->setRawSetting($pubId, self::PROP_WORK_NUMBER, $value);
        $this->setRawSetting($pubId, self::SETTING_DERIVED, '1');
    }
    // ------------------------------------------------------------------ //
    //  Older articles without any number                                 //
    // ------------------------------------------------------------------ //

    /**
     * The numbers the chosen way would give to published articles that have neither
     * Pages nor an Article Number, oldest first, each with its own publication year.
     * Nothing is written.
     *
     * @param int   $contextId
     * @param array $old    the `old` list of processJournal()
     * @param array $config ArticleNumberNumbering config
     * @return array {rows:array, signature:string} each row gets `number` or `error`
     */
    public function planOldNumbers($contextId, array $old, $config)
    {
        $state = ArticleNumberNumbering::state($this->numberRows($contextId));
        usort($old, function ($a, $b) {
            $c = strcmp((string) $a['date'], (string) $b['date']);
            return $c !== 0 ? $c : ($a['submissionId'] <=> $b['submissionId']);
        });
        $rows = array();
        $ids = array();
        $nums = array();
        foreach ($old as $o) {
            $year = $o['date'] !== '' ? (int) substr($o['date'], 0, 4) : null;
            $res = $this->generateFor($contextId, $o['issueId'], $o['submissionId'], $config, $year, $state);
            if (isset($res['number'])) {
                ArticleNumberNumbering::remember($state, $res['number'], $o['issueId'] ? (int) $o['issueId'] : null);
                $o['number'] = $res['number'];
            } else {
                $o['number'] = '';
                $o['error'] = $res['error'];
            }
            $ids[] = $o['pubId'];
            $nums[] = $o['pubId'] . ':' . $o['number'];
            $rows[] = $o;
        }
        // The signature covers the numbers too (a random number is only fixed at approval, so ids only there).
        return array('rows' => $rows, 'signature' => md5(implode('|', $ids) . '#' . ($config['method'] === 'random' ? '' : implode('|', $nums))));
    }

    /**
     * Give those articles their numbers. Done under the numbering lock, and only when
     * the list is still the one the person looked at.
     *
     * @param int    $contextId
     * @param array  $old       fresh `old` list of processJournal()
     * @param array  $config
     * @param string $signature what the list showed
     * @return array {error:string} or {written:int, skipped:int, rows:array}
     */
    public function applyOldNumbers($contextId, array $old, $config, $signature)
    {
        $locked = $this->lock($contextId);
        try {
            $plan = $this->planOldNumbers($contextId, $old, $config);
            if ($signature === '' || $signature !== $plan['signature']) {
                return array('error' => 'stale');
            }
            $written = 0;
            $skipped = 0;
            $done = array();
            foreach ($plan['rows'] as $row) {
                if ($row['number'] === '') {
                    $skipped++;
                    continue;
                }
                $this->writeDerived($row['pubId'], $row['number']);
                $written++;
                $done[] = $row;
            }
            return array('written' => $written, 'skipped' => $skipped, 'rows' => $done);
        } finally {
            if ($locked) {
                $this->unlock($contextId);
            }
        }
    }

    /**
     * Looks at the numbers the journal already has and, when they follow one pattern,
     * says where to carry on. Only a suggestion; null when there is none.
     *
     * @param int $contextId
     * @return array|null array('config' => array, 'last' => string, 'next' => string)
     */
    public function suggestContinuation($contextId, $currentMethod = null)
    {
        // The pattern has to show in the Article Number field itself; numbers still in
        // Pages only move the place to carry on from.
        $given = $this->articleNumberRows($contextId);
        if (!$given || !ArticleNumberNumbering::suggestContinuation($this->withYears($given), $currentMethod)) {
            return null;
        }
        $inPages = array_filter($this->pagesRows($contextId), function ($row) {
            return !$row['plain'];
        });
        return ArticleNumberNumbering::suggestContinuation($this->withYears(array_merge($given, $inPages)), $currentMethod);
    }

    /**
     * The rows of numberRows() in the shape suggestContinuation() reads: value and issue year.
     *
     * @return array each array('value' => string, 'year' => int|null)
     */
    private function withYears(array $rows)
    {
        $years = array();
        $in = array();
        foreach ($rows as $row) {
            $iid = $row['issueId'];
            if ($iid && !array_key_exists($iid, $years)) {
                $d = $this->issueDetails($iid);
                $years[$iid] = $d['year'];
            }
            $in[] = array('value' => $row['value'], 'year' => $iid ? $years[$iid] : null);
        }
        return $in;
    }

    // ------------------------------------------------------------------ //
    //  Giving numbers (year and counter, running counter, ...)           //
    // ------------------------------------------------------------------ //

    /**
     * The submission that has this number in Pages and no Article Number yet, within the
     * uniqueness setting; null when there is none. Same rows as for giving a number.
     *
     * @return int|null
     */
    public function findPagesCollision($contextId, $value, $excludeSubmissionId, $scope, $issueId = null)
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || ($scope === 'issue' && !$issueId)) {
            return null;
        }
        foreach ($this->pagesRows($contextId, $excludeSubmissionId, $value) as $row) {
            if (strtolower($row['value']) === $value && ($scope !== 'issue' || $row['issueId'] === (int) $issueId)) {
                return $row['submissionId'];
            }
        }
        return null;
    }

    /**
     * Every number already used in the journal, with the issue of its article: the
     * Article Numbers, and the numbers still written in Pages (see pagesRows()).
     *
     * @param int      $contextId
     * @param int|null $exceptSubmissionId other versions of this article do not count against it
     * @return array each array('value' => string, 'issueId' => int|null, 'plain' => bool)
     */
    public function numberRows($contextId, $exceptSubmissionId = null)
    {
        return array_merge($this->articleNumberRows($contextId, $exceptSubmissionId), $this->pagesRows($contextId, $exceptSubmissionId));
    }

    /**
     * The values of the Article Number field.
     *
     * @return array see numberRows()
     */
    private function articleNumberRows($contextId, $exceptSubmissionId = null)
    {
        $from = self::issueIdIsColumn()
            ? "SELECT wn.setting_value AS v, p.issue_id AS i
               FROM publication_settings wn
               JOIN publications p ON p.publication_id = wn.publication_id"
            : "SELECT wn.setting_value AS v, iss.setting_value AS i
               FROM publication_settings wn
               JOIN publications p ON p.publication_id = wn.publication_id
               LEFT JOIN publication_settings iss ON iss.publication_id = wn.publication_id AND iss.setting_name = 'issueId' AND iss.locale = ''";
        $rows = DB::select($from . "
               JOIN submissions s ON s.submission_id = p.submission_id
               WHERE wn.setting_name = ? AND wn.locale = '' AND wn.setting_value <> '' AND s.context_id = ? AND p.submission_id <> ?",
            array(self::PROP_WORK_NUMBER, (int) $contextId, (int) $exceptSubmissionId));
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('value' => (string) $row->v, 'issueId' => $row->i ? (int) $row->i : null, 'plain' => false);
        }
        return $out;
    }

    /**
     * Numbers that stand in Pages and were not copied to the Article Number field yet.
     * They are not given to another article: readers already cite those of published
     * articles, and those of articles in progress are copied when they are published.
     * Same rule as the Scan: no Article Number, and a Pages value it would convert.
     * Declined submissions (status 4) do not count. A plain number ("7") may be a real page, so it is marked
     * `plain`: not given again, but the counter does not go on from it. Page ranges and
     * unclear values do not count.
     *
     * @param string|null $like only rows whose Pages value contains this lower-case text (keeps a single check cheap)
     * @return array see numberRows(), with 'submissionId' added
     */
    private function pagesRows($contextId, $exceptSubmissionId = null, $like = null)
    {
        $params = array(self::PROP_WORK_NUMBER, (int) $contextId, (int) $exceptSubmissionId);
        $filter = '';
        if ($like !== null) {
            $filter = ' AND LOWER(pg.setting_value) LIKE ?';
            $params[] = '%' . addcslashes($like, '\\%_') . '%';
        }
        $issue = self::issueIdIsColumn()
            ? array('p.issue_id', '')
            : array('iss.setting_value', "LEFT JOIN publication_settings iss ON iss.publication_id = p.publication_id AND iss.setting_name = 'issueId' AND iss.locale = ''");
        $rows = DB::select("SELECT s.submission_id AS sid, pg.setting_value AS v, " . $issue[0] . " AS i
               FROM submissions s
               JOIN publications p ON p.publication_id = s.current_publication_id
               JOIN publication_settings pg ON pg.publication_id = p.publication_id AND pg.setting_name = 'pages' AND pg.locale = ''
               LEFT JOIN publication_settings wn ON wn.publication_id = p.publication_id AND wn.setting_name = ? AND wn.locale = ''
               " . $issue[1] . "
               WHERE s.context_id = ? AND s.submission_id <> ? AND s.status IN (1, 3, 5)
                 AND pg.setting_value <> '' AND (wn.setting_value IS NULL OR wn.setting_value = '')" . $filter,
            $params);
        $out = array();
        foreach ($rows as $row) {
            $class = self::classifyPages($row->v);
            $plain = $class === 'manual' && self::manualReason($row->v) === 'number';
            if ($class === 'derive' || $plain) {
                $out[] = array('value' => trim((string) $row->v), 'issueId' => $row->i ? (int) $row->i : null, 'plain' => $plain, 'submissionId' => (int) $row->sid);
            }
        }
        return $out;
    }

    /**
     * Year, volume and number of an issue.
     *
     * @param mixed $issueId
     * @return array
     */
    public function issueDetails($issueId)
    {
        $none = array('year' => null, 'volume' => null, 'number' => null);
        if (!$issueId) {
            return $none;
        }
        $issue = Repo::issue()->get((int) $issueId);
        return $issue
            ? array('year' => $issue->getYear() ?: null, 'volume' => $issue->getVolume(), 'number' => $issue->getNumber())
            : $none;
    }

    /**
     * The next number for a publication, by the journal's chosen way.
     *
     * @param int         $contextId
     * @param object      $publication
     * @param array       $config      ArticleNumberNumbering config
     * @param int|null    $yearOverride e.g. an old article's own publication year
     * @param array|null  $state       numbers in use (built when null); a batch passes its own
     * @return array number / error, see ArticleNumberNumbering::next()
     */
    public function generate($contextId, $publication, $config, $yearOverride = null, $state = null)
    {
        return $this->generateFor($contextId, $publication->getData('issueId'), (int) $publication->getData('submissionId'), $config, $yearOverride, $state);
    }

    /**
     * Same as generate(), from the issue and submission ids alone.
     *
     * @return array number / error, see ArticleNumberNumbering::next()
     */
    public function generateFor($contextId, $issueId, $submissionId, $config, $yearOverride = null, $state = null)
    {
        $issue = $this->issueDetails($issueId);
        $submissionId = (int) $submissionId;
        $context = array(
            'year' => $yearOverride ?: ($issue['year'] ?: (int) date('Y')),
            'issueId' => $issueId ? (int) $issueId : null,
            'volume' => $issue['volume'],
            'number' => $issue['number'],
            'submissionId' => $submissionId,
            'uniqueness' => $this->getUniquenessScope($contextId),
        );
        if ($state === null) {
            $state = ArticleNumberNumbering::state($this->numberRows($contextId, $submissionId));
        }
        return ArticleNumberNumbering::next($config, $context, $state);
    }

    /**
     * An example number for each way, worked out from this journal's own numbers.
     *
     * @param int   $contextId
     * @param array $config    sub-settings (prefix, digits...) to use for every way
     * @return array method => example string (empty when none can be shown)
     */
    public function examples($contextId, $config)
    {
        $state = ArticleNumberNumbering::state($this->numberRows($contextId));
        $latest = DB::table('issues')->where('journal_id', (int) $contextId)->orderByDesc('date_published')->orderByDesc('issue_id')->first();
        $details = $latest ? $this->issueDetails($latest->issue_id) : array('year' => null, 'volume' => null, 'number' => null);
        $context = array(
            'year' => (int) date('Y'),
            'issueId' => $latest ? (int) $latest->issue_id : null,
            'volume' => $details['volume'],
            'number' => $details['number'],
            'submissionId' => (int) DB::table('submissions')->where('context_id', (int) $contextId)->max('submission_id') + 1,
            'uniqueness' => $this->getUniquenessScope($contextId),
        );
        $out = array();
        foreach (ArticleNumberNumbering::METHODS as $method) {
            if ($method === 'manual') {
                continue;
            }
            $res = ArticleNumberNumbering::next(array_merge($config, array('method' => $method)), $context, $state);
            $out[$method] = isset($res['number']) ? $res['number'] : '';
        }
        return $out;
    }

    /**
     * Name of the numbering lock: short (MySQL allows 64 characters), so a long
     * database name cannot stop it from being taken.
     */
    private function lockName($contextId)
    {
        return 'anp_' . md5((string) DB::connection()->getDatabaseName()) . '_' . (int) $contextId;
    }

    /**
     * Was this article published before (so a number given now would change how it is cited)?
     * Looks at the article's own history, not at the publication date, which an editor may
     * type in for an article that was never published here: another version that is
     * published, or the event log of a real publication (an unscheduling alone does not count).
     *
     * @param int $submissionId
     * @param int $exceptPublicationId the publication being published now
     * @return bool
     */
    public function wasPublishedBefore($submissionId, $exceptPublicationId)
    {
        $submissionId = (int) $submissionId;
        if (DB::table('publications')->where('submission_id', $submissionId)->where('publication_id', '<>', (int) $exceptPublicationId)->where('status', 3)->exists()) {
            return true;
        }
        $published = $unpublished = $scheduled = false;
        $entries = DB::table('event_log')
            ->where('assoc_type', 1048585)->where('assoc_id', $submissionId)
            ->whereIn('event_type', array(0x10000006, 0x10000007))
            ->get(array('event_type', 'message'));
        foreach ($entries as $e) {
            $msg = (string) $e->message;
            if ((int) $e->event_type === 0x10000007) {
                $unpublished = true;
            } elseif ($msg === 'publication.event.published' || $msg === 'publication.event.versionPublished') {
                $published = true;
            } else {
                $scheduled = true;
            }
        }
        return $published || ($unpublished && !$scheduled);
    }

    /**
     * Hold a lock while a number is worked out and saved, so two editors who publish
     * at the same moment cannot get the same one. MySQL / MariaDB and PostgreSQL;
     * elsewhere the duplicate check still catches a clash.
     *
     * @return bool whether a lock is held
     */
    public function lock($contextId)
    {
        try {
            $driver = DB::connection()->getDriverName();
            $name = $this->lockName($contextId);
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $row = DB::selectOne('SELECT GET_LOCK(?, 10) AS l', array($name));
                return $row && (int) $row->l === 1;
            }
            if ($driver === 'pgsql') {
                DB::select('SELECT pg_advisory_lock(?)', array(crc32($name)));
                return true;
            }
        } catch (\Throwable $e) {
            error_log('articleNumber: could not take the numbering lock: ' . $e->getMessage());
        }
        return false;
    }

    public function unlock($contextId)
    {
        try {
            $driver = DB::connection()->getDriverName();
            $name = $this->lockName($contextId);
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::select('SELECT RELEASE_LOCK(?)', array($name));
            } elseif ($driver === 'pgsql') {
                DB::select('SELECT pg_advisory_unlock(?)', array(crc32($name)));
            }
        } catch (\Throwable $e) {
            // the lock is released when the request ends anyway
        }
    }

    /**
     * Human-readable issue label (e.g. "Vol. 4 No. 2 (2026)") for the reports,
     * cached per run. Empty when the publication is not assigned to an issue.
     *
     * @param mixed $issueId
     * @param array $cache
     * @return string
     */
    private function issueLabel($issueId, array &$cache)
    {
        $issueId = (int) $issueId;
        if ($issueId <= 0) return '';
        if (!isset($cache[$issueId])) {
            $issue = Repo::issue()->get($issueId);
            $cache[$issueId] = $issue ? (string) $issue->getIssueIdentification() : '';
        }
        return $cache[$issueId];
    }

    // ------------------------------------------------------------------ //
    //  Raw publication_settings helpers                                  //
    // ------------------------------------------------------------------ //

    private function getRawSetting($pubId, $name)
    {
        $value = DB::table('publication_settings')
            ->where('publication_id', (int) $pubId)
            ->where('setting_name', $name)
            ->where('locale', '')
            ->value('setting_value');
        return $value === null ? null : (string) $value;
    }

    private function setRawSetting($pubId, $name, $value)
    {
        DB::table('publication_settings')->updateOrInsert(
            ['publication_id' => (int) $pubId, 'locale' => '', 'setting_name' => $name],
            ['setting_value' => (string) $value]
        );
    }

    private function deleteRawSetting($pubId, $name)
    {
        DB::table('publication_settings')
            ->where('publication_id', (int) $pubId)
            ->where('setting_name', $name)
            ->where('locale', '')
            ->delete();
    }
}
