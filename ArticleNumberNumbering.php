<?php
/**
 * @file ArticleNumberNumbering.php
 *
 * Article Number Plugin for OJS: the ways of giving a number (year and counter, running counter,
 * submission number, random, own format). Plain PHP with no OJS dependency, so the rules can be
 * tested on their own. Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\articleNumber;

class ArticleNumberNumbering
{
    /** Ways to give an Article Number. */
    const METHODS = array('manual', 'yearSeq', 'continuous', 'submissionId', 'random', 'custom');

    /** Below this many free 4-digit random values the next number gets 5 digits. */
    const RANDOM_MIN_FREE = 900;

    /**
     * Settings with their defaults. The "prefix" is the letter(s) before the digits
     * ("e" by default, may be empty).
     *
     * @return array
     */
    public static function defaults()
    {
        return array(
            'method' => 'manual',
            'prefix' => 'e',
            'yearSeqWidth' => 2,        // yearSeq: digits of the in-year counter (2 to 8; the panel offers 2 and 3)
            'contWidth' => 4,           // continuous: 0 (none) or 1 to 12 digits (the panel offers 4 and 5)
            'contStart' => 1,           // continuous: first number
            'randomDigits' => 4,        // random: 4 or 5 digits
            'customFormat' => '{yil}-{sira}',
            'customWidth' => 3,         // custom: digits of {sira} (0, 2, 3 or 4)
            'customReset' => 'year',    // custom: counter restarts per 'issue', 'year' or 'never'
        );
    }

    /**
     * Clean up whatever came from the form or the settings table.
     *
     * @param array $config
     * @return array
     */
    public static function normalize($config)
    {
        $c = array_merge(self::defaults(), is_array($config) ? $config : array());
        if (!in_array($c['method'], self::METHODS, true)) {
            $c['method'] = 'manual';
        }
        $c['prefix'] = substr(preg_replace('/[^A-Za-z0-9._\-]/', '', (string) $c['prefix']), 0, 10);
        $c['yearSeqWidth'] = ((int) $c['yearSeqWidth'] >= 2 && (int) $c['yearSeqWidth'] <= 8) ? (int) $c['yearSeqWidth'] : 2;
        $c['contWidth'] = ((int) $c['contWidth'] >= 0 && (int) $c['contWidth'] <= 12) ? (int) $c['contWidth'] : 4;
        $c['contStart'] = max(1, (int) $c['contStart']);
        $c['randomDigits'] = ((int) $c['randomDigits'] === 5) ? 5 : 4;
        $format = self::cleanFormat((string) $c['customFormat']);
        $c['customFormat'] = substr($format === '' ? '{yil}-{sira}' : $format, 0, 80);
        $c['customWidth'] = in_array((int) $c['customWidth'], array(0, 2, 3, 4), true) ? (int) $c['customWidth'] : 3;
        $c['customReset'] = in_array($c['customReset'], array('issue', 'year', 'never'), true) ? $c['customReset'] : 'year';
        return $c;
    }

    /** The parts a format may hold: year, short year, volume, issue, counter. */
    const FORMAT_TOKENS = '/(\{(?:yil2|yil|cilt|sayi|sira)\})/';

    /**
     * A format keeps its five codes; everything else is cut down to letters, digits,
     * dot, hyphen and underscore (no spaces, no tags, no other signs).
     *
     * @param string $format
     * @return string
     */
    public static function cleanFormat($format)
    {
        $out = '';
        foreach (preg_split(self::FORMAT_TOKENS, trim($format), -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $piece) {
            $out .= ($i % 2 === 1) ? $piece : preg_replace('/[^A-Za-z0-9._\-]/', '', $piece);
        }
        return $out;
    }

    /** Volume and issue values go into a number the same way: only letters, digits, dot, hyphen, underscore. */
    private static function cleanPart($value)
    {
        return preg_replace('/[^A-Za-z0-9._\-]/', '', (string) $value);
    }

    /**
     * The settings out of the form fields (or the preview request).
     *
     * @param array $in field name => value
     * @return array
     */
    public static function fromInput($in)
    {
        $map = array(
            'method' => 'numberingMethod',
            'prefix' => 'numberPrefix',
            'yearSeqWidth' => 'numberYearWidth',
            'contWidth' => 'numberContWidth',
            'contStart' => 'numberContStart',
            'randomDigits' => 'numberRandomDigits',
            'customFormat' => 'numberCustomFormat',
            'customWidth' => 'numberCustomWidth',
            'customReset' => 'numberCustomReset',
        );
        $config = array();
        foreach ($map as $key => $field) {
            if (isset($in[$field])) {
                $config[$key] = $in[$field];
            }
        }
        return self::normalize($config);
    }

    /**
     * What a journal that used the old "suggestion" template gets, so that updating
     * never changes how its numbers are suggested: the template becomes a custom
     * format, and the counter keeps restarting in each issue (as it always did).
     *
     * @param string $template e.g. "e{:04d}"
     * @return array
     */
    public static function fromLegacyTemplate($template)
    {
        $template = (string) $template === '' ? 'e{:04d}' : (string) $template;
        $width = 0;
        $format = preg_replace_callback('/\{:0(\d+)d\}|\{:d\}|\{n\}/', function ($m) use (&$width) {
            $width = isset($m[1]) ? (int) $m[1] : 0;
            return '{sira}';
        }, $template, 1);
        if (strpos($format, '{sira}') === false) {
            $format .= '{sira}';
        }
        $format = str_replace(array('{:d}', '{n}'), '', $format);
        if (!in_array($width, array(0, 2, 3, 4), true)) {
            $width = ($width > 4) ? 4 : 0;
        }
        return self::normalize(array(
            'method' => 'custom',
            'customFormat' => $format,
            'customWidth' => $width,
            'customReset' => 'issue',
        ));
    }

    /**
     * The numbers already in use, in the shape next() works on.
     *
     * @param array $rows each array('value' => string, 'issueId' => int|null, 'plain' => bool);
     *                    a plain row is only kept from being given again, it does not move the counter
     * @return array
     */
    public static function state($rows)
    {
        $state = array('rows' => array(), 'all' => array(), 'issue' => array());
        foreach ((array) $rows as $row) {
            self::remember($state, $row['value'], isset($row['issueId']) ? $row['issueId'] : null, empty($row['plain']));
        }
        return $state;
    }

    /**
     * Note a number that is now taken (so the next one in a batch differs).
     *
     * @param bool $counts false: the value is taken, but the counter does not go on from it
     */
    public static function remember(&$state, $value, $issueId = null, $counts = true)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return;
        }
        if ($counts) {
            $state['rows'][] = array('value' => $value, 'issueId' => $issueId ? (int) $issueId : null);
        }
        $key = strtolower($value);
        $state['all'][$key] = true;
        if ($issueId) {
            $state['issue'][(int) $issueId][$key] = true;
        }
    }

    /**
     * Is the value already used, within the journal's uniqueness setting?
     *
     * @param string $uniqueness 'journal' or 'issue'
     */
    public static function taken($value, $state, $uniqueness = 'journal', $issueId = null)
    {
        $key = strtolower(trim((string) $value));
        if ($uniqueness === 'issue') {
            return $issueId && isset($state['issue'][(int) $issueId][$key]);
        }
        return isset($state['all'][$key]);
    }

    /**
     * The next number.
     *
     * @param array $config see defaults()
     * @param array $context year (int), issueId, volume, number, submissionId, uniqueness ('journal'|'issue')
     * @param array $state from state()
     * @return array number + notice, or error: array('number' => 'e2607', 'notice' => null|'randomFiveDigits')
     *               or array('error' => 'manual'|'idTaken'|'randomFull'|'needIssue'|'customTaken')
     */
    public static function next($config, $context, $state)
    {
        $c = self::normalize($config);
        $uniq = isset($context['uniqueness']) ? $context['uniqueness'] : 'journal';
        $issueId = isset($context['issueId']) ? $context['issueId'] : null;
        $year = isset($context['year']) && (int) $context['year'] > 0 ? (int) $context['year'] : (int) date('Y');
        $p = $c['prefix'];

        switch ($c['method']) {
            case 'yearSeq':
                $lead = $p . substr((string) $year, -2);
                $seq = self::maxDigits($state, '/^' . preg_quote($lead, '/') . '(\d+)$/i') + 1;
                return self::firstFree(function ($n) use ($lead, $c) {
                    return $lead . str_pad((string) $n, $c['yearSeqWidth'], '0', STR_PAD_LEFT);
                }, $seq, $state, $uniq, $issueId);

            case 'continuous':
                $seq = max(self::maxDigits($state, '/^' . preg_quote($p, '/') . '(\d+)$/i') + 1, $c['contStart']);
                return self::firstFree(function ($n) use ($p, $c) {
                    return $p . str_pad((string) $n, $c['contWidth'], '0', STR_PAD_LEFT);
                }, $seq, $state, $uniq, $issueId);

            case 'submissionId':
                if (empty($context['submissionId'])) {
                    return array('error' => 'idTaken');
                }
                $candidate = $p . (int) $context['submissionId'];
                return self::taken($candidate, $state, $uniq, $issueId)
                    ? array('error' => 'idTaken')
                    : array('number' => $candidate, 'notice' => null);

            case 'random':
                return self::randomNumber($c, $state, $uniq, $issueId, isset($context['rand']) ? $context['rand'] : null);

            case 'custom':
                return self::customNumber($c, $context, $year, $state, $uniq, $issueId);
        }
        return array('error' => 'manual');
    }

    /** Highest counter among the numbers matching the pattern (0 when none). */
    private static function maxDigits($state, $pattern, $onlyIssue = null)
    {
        $max = 0;
        foreach ($state['rows'] as $row) {
            if ($onlyIssue !== null && (int) $row['issueId'] !== (int) $onlyIssue) {
                continue;
            }
            if (preg_match($pattern, $row['value'], $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $max;
    }

    /** First counter value from $n on whose number nobody uses. */
    private static function firstFree($make, $n, $state, $uniq, $issueId)
    {
        for ($tries = 0; $tries < 100000; $tries++, $n++) {
            $candidate = $make($n);
            if (!self::taken($candidate, $state, $uniq, $issueId)) {
                return array('number' => $candidate, 'notice' => null);
            }
        }
        return array('error' => 'customTaken');
    }

    private static function randomNumber($c, $state, $uniq, $issueId, $rand)
    {
        $digits = $c['randomDigits'];
        $notice = null;
        if ($digits === 4) {
            $used = 0;
            foreach ($state['rows'] as $row) {
                if (preg_match('/^' . preg_quote($c['prefix'], '/') . '[1-9]\d{3}$/', $row['value'])) {
                    $used++;
                }
            }
            if (9000 - $used < self::RANDOM_MIN_FREE) {
                $digits = 5;
                $notice = 'randomFiveDigits';
            }
        }
        $low = (int) pow(10, $digits - 1);
        $high = (int) pow(10, $digits) - 1;
        for ($tries = 0; $tries < 1000; $tries++) {
            $n = $rand ? (int) call_user_func($rand, $low, $high) : mt_rand($low, $high);
            $candidate = $c['prefix'] . $n;
            if (!self::taken($candidate, $state, $uniq, $issueId)) {
                return array('number' => $candidate, 'notice' => $notice, 'digits' => $digits);
            }
        }
        return array('error' => 'randomFull');
    }

    private static function customNumber($c, $context, $year, $state, $uniq, $issueId)
    {
        $format = $c['customFormat'];
        $needsIssue = (strpos($format, '{cilt}') !== false || strpos($format, '{sayi}') !== false);
        if ($needsIssue && !$issueId) {
            return array('error' => 'needIssue');
        }
        $values = array(
            '{yil}' => (string) $year,
            '{yil2}' => substr((string) $year, -2),
            '{cilt}' => isset($context['volume']) ? self::cleanPart($context['volume']) : '',
            '{sayi}' => isset($context['number']) ? self::cleanPart($context['number']) : '',
        );
        $filled = strtr($format, $values);
        if (strpos($filled, '{sira}') === false) {
            return self::taken($filled, $state, $uniq, $issueId)
                ? array('error' => 'customTaken')
                : array('number' => $filled, 'notice' => null);
        }
        // Counter: the first {sira} is the counter, look at the numbers that fit the format.
        $parts = explode('{sira}', $filled);
        $quoted = array_map(function ($part) {
            return preg_quote($part, '/');
        }, $parts);
        $regex = '/^' . $quoted[0] . '(\d+)' . implode('\d+', array_slice($quoted, 1)) . '$/i';
        if ($c['customReset'] === 'never') {
            $max = self::maxDigits($state, self::wildcardRegex($format));
        } elseif ($c['customReset'] === 'issue') {
            $max = $issueId ? self::maxDigits($state, $regex, $issueId) : 0;
        } else {
            $max = self::maxDigits($state, $regex);
        }
        return self::firstFree(function ($n) use ($parts, $c) {
            return implode(str_pad((string) $n, $c['customWidth'], '0', STR_PAD_LEFT), $parts);
        }, $max + 1, $state, $uniq, $issueId);
    }

    /** Pattern for "this format with any year / volume / issue and a counter". */
    private static function wildcardRegex($format)
    {
        $quoted = preg_quote($format, '/');
        $quoted = str_replace(array('\{yil\}', '\{yil2\}', '\{cilt\}', '\{sayi\}'), array('\d{4}', '\d{2}', '[^\s]+?', '[^\s]+?'), $quoted);
        $pieces = explode('\{sira\}', $quoted);
        return '/^' . $pieces[0] . '(\d+)' . implode('\d+', array_slice($pieces, 1)) . '$/i';
    }

    /**
     * Do these counters follow one another closely (a few gaps are fine)? Random or
     * far-apart numbers do not.
     *
     * @param int[] $counters
     * @return bool
     */
    private static function followsOn($counters)
    {
        $counters = array_values(array_unique($counters));
        $n = count($counters);
        if ($n < 3) {
            return true;
        }
        return $n >= 0.5 * (max($counters) - min($counters) + 1);
    }

    /**
     * Looks at the numbers a journal already has and, when they follow one pattern,
     * says where to carry on. Only a suggestion. Numbers that are not close to one
     * another (random ones) give no suggestion; neither does a journal that already
     * chose random.
     *
     * @param array       $rows each array('value' => string, 'year' => int|null)
     * @param string|null $currentMethod the way the journal has chosen now
     * @return array|null array('config' => array, 'last' => string, 'next' => string)
     */
    public static function suggestContinuation($rows, $currentMethod = null)
    {
        if ($currentMethod === 'random') {
            return null;
        }
        $parsed = array();
        foreach ((array) $rows as $row) {
            if (preg_match('/^([A-Za-z]*)(\d+)$/', trim((string) $row['value']), $m)) {
                $parsed[] = array('prefix' => $m[1], 'digits' => $m[2], 'year' => isset($row['year']) ? (int) $row['year'] : null, 'value' => $row['value']);
            }
        }
        $total = count((array) $rows);
        if ($total < 3 || count($parsed) < 0.8 * $total) {
            return null;
        }
        $prefixes = array_count_values(array_map(function ($r) { return $r['prefix']; }, $parsed));
        arsort($prefixes);
        $prefix = (string) key($prefixes);
        $same = array_values(array_filter($parsed, function ($r) use ($prefix) { return $r['prefix'] === $prefix; }));
        if (count($same) < 0.8 * $total) {
            return null;
        }
        // Year + counter: the first two digits are the last two digits of the year.
        $withYear = array_values(array_filter($same, function ($r) { return $r['year']; }));
        if (count($withYear) >= 3) {
            $fit = array_values(array_filter($withYear, function ($r) {
                return strlen($r['digits']) >= 4 && strlen($r['digits']) <= 10 && substr($r['digits'], 0, 2) === substr((string) $r['year'], -2);
            }));
            if (count($fit) >= 0.8 * count($withYear)) {
                $widths = array_count_values(array_map(function ($r) { return strlen($r['digits']) - 2; }, $fit));
                arsort($widths);
                $width = max(2, min(8, (int) key($widths)));
                // The counters of each year must follow one another.
                $byYear = array();
                foreach ($fit as $r) {
                    $byYear[$r['year']][] = (int) substr($r['digits'], 2);
                }
                $loose = 0;
                foreach ($byYear as $counters) {
                    if (!self::followsOn($counters)) {
                        $loose += count($counters);
                    }
                }
                if ($loose > 0.2 * count($fit)) {
                    return null;
                }
                $best = null;
                foreach ($fit as $r) {
                    $key = sprintf('%04d-%09d', $r['year'], (int) substr($r['digits'], 2));
                    if ($best === null || $key > $best[0]) {
                        $best = array($key, $r);
                    }
                }
                $config = self::normalize(array('method' => 'yearSeq', 'prefix' => $prefix, 'yearSeqWidth' => $width));
                $next = self::next($config, array('year' => (int) $best[1]['year']), self::state(array_map(function ($r) { return array('value' => $r['value']); }, $same)));
                return isset($next['number']) ? array('config' => $config, 'last' => $best[1]['value'], 'next' => $next['number']) : null;
            }
        }
        // One running counter.
        if (!self::followsOn(array_map(function ($r) { return (int) $r['digits']; }, $same))) {
            return null;
        }
        $lengths = array_count_values(array_map(function ($r) { return strlen($r['digits']); }, $same));
        arsort($lengths);
        $len = (int) key($lengths);
        $leadingZero = false;
        foreach ($same as $r) {
            if (strlen($r['digits']) === $len && $len > 1 && $r['digits'][0] === '0') {
                $leadingZero = true;
                break;
            }
        }
        // The digits found are kept: e0231470 goes on as e0231471 (7 digits), never e231471.
        $padded = $len <= 12 && $lengths[$len] >= 0.8 * count($same) && (in_array($len, array(4, 5), true) || $leadingZero);
        $max = null;
        foreach ($same as $r) {
            if ($max === null || (int) $r['digits'] > (int) $max['digits']) {
                $max = $r;
            }
        }
        $config = self::normalize(array('method' => 'continuous', 'prefix' => $prefix, 'contWidth' => $padded ? $len : 0, 'contStart' => (int) $max['digits'] + 1));
        $next = self::next($config, array(), self::state(array_map(function ($r) { return array('value' => $r['value']); }, $same)));
        return isset($next['number']) ? array('config' => $config, 'last' => $max['value'], 'next' => $next['number']) : null;
    }
}
