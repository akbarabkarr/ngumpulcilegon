<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Deteksi teks acak, placeholder, pengulangan, dan informasi event yang
 * terlalu minim untuk judul/deskripsi event.
 *
 * Daftar placeholder, filler, keyboard walk, dan bigram konsonan disimpan
 * sebagai konstanta terstruktur agar mudah ditambah tanpa mengubah alur
 * pemeriksaan.
 */
final class NonsenseContentDetector
{
    /**
     * Placeholder yang jelas tidak menjelaskan event. Cocok bila seluruh
     * isian hanya berisi placeholder/filler atau berupa frasa placeholder.
     *
     * @var array<string, bool>
     */
    public const PLACEHOLDER_WORDS = [
        'test' => true,
        'testing' => true,
        'tes' => true,
        'tester' => true,
        'coba' => true,
        'contoh' => true,
        'sample' => true,
        'dummy' => true,
        'placeholder' => true,
        'lorem' => true,
        'ipsum' => true,
        'dolor' => true,
        'sit' => true,
        'amet' => true,
        'consectetur' => true,
        'adipiscing' => true,
        'elit' => true,
        'sed' => true,
        'eiusmod' => true,
        'tempor' => true,
        'incididunt' => true,
        'labore' => true,
        'magna' => true,
        'aliqua' => true,
        'foo' => true,
        'baz' => true,
        'xxx' => true,
        'bla' => true,
        'blabla' => true,
        'wkwk' => true,
        'wk' => true,
        'haha' => true,
        'hehe' => true,
        'hihi' => true,
        'huhu' => true,
        'xixi' => true,
        'hah' => true,
        'heh' => true,
    ];

    /**
     * Filler hanya dipakai bersama placeholder; kata ini tidak ditolak bila
     * muncul dalam teks yang bermakna.
     *
     * @var array<string, bool>
     */
    public const FILLER_WORDS = [
        'ini' => true,
        'hanya' => true,
        'saja' => true,
        'aja' => true,
        'doang' => true,
        'dong' => true,
        'deh' => true,
        'ya' => true,
        'yah' => true,
        'kok' => true,
        'sih' => true,
        'untuk' => true,
        'buat' => true,
        'di' => true,
        'ke' => true,
        'dari' => true,
        'yang' => true,
        'dan' => true,
        'atau' => true,
        'event' => true,
        'acara' => true,
        'kegiatan' => true,
        'judul' => true,
        'nama' => true,
        'deskripsi' => true,
        'info' => true,
        'informasi' => true,
        'isi' => true,
        'teks' => true,
        'tulisan' => true,
        'sekadar' => true,
        'sekedar' => true,
        'mohon' => true,
        'tolong' => true,
    ];

    /**
     * @var array<int, string>
     */
    public const PLACEHOLDER_PHRASES = [
        'lorem ipsum',
        'lorem ipsum dolor sit amet',
        'test test test',
        'contoh saja',
        'hanya contoh',
        'sekedar contoh',
        'sekadar contoh',
        'isi deskripsi',
        'nama event',
        'judul event',
        'teks contoh',
        'sample text',
        'dummy text',
        'placeholder text',
        'ini hanya test',
        'hanya test',
        'coba coba',
    ];

    /**
     * @var array<int, string>
     */
    private const KEYBOARD_ROWS = [
        'qwertyuiop',
        'asdfghjkl',
        'zxcvbnm',
    ];

    /**
     * @var array<int, string>
     */
    private const KEYBOARD_WALKS = [
        'qazwsx',
        'wsxedc',
        'rfvtgb',
        'tgbyhn',
        'ujmik',
        'zaqwsx',
        'xswzaq',
        'qweasd',
        'asdzxc',
        'qazxsw',
        'qazwsxedc',
        'qweasdzxc',
        '1qaz2wsx',
        '2wsx3edc',
    ];

    /**
     * Bigram konsonan yang lazim di bahasa Indonesia, Inggris, dan istilah
     * lokal. Bigram yang mengandung vokal selalu dianggap wajar.
     *
     * @var array<string, bool>
     */
    private const COMMON_CONSONANT_BIGRAMS = [
        'ng' => true,
        'ny' => true,
        'sy' => true,
        'kh' => true,
        'gh' => true,
        'ch' => true,
        'sh' => true,
        'th' => true,
        'ph' => true,
        'wh' => true,
        'ck' => true,
        'qu' => true,
        'st' => true,
        'sp' => true,
        'sk' => true,
        'sm' => true,
        'sn' => true,
        'sl' => true,
        'sw' => true,
        'tr' => true,
        'pr' => true,
        'br' => true,
        'kr' => true,
        'gr' => true,
        'fr' => true,
        'dr' => true,
        'cr' => true,
        'pl' => true,
        'kl' => true,
        'bl' => true,
        'fl' => true,
        'gl' => true,
        'cl' => true,
        'tw' => true,
        'dw' => true,
        'gn' => true,
        'kn' => true,
        'wr' => true,
        'mp' => true,
        'mb' => true,
        'nt' => true,
        'nd' => true,
        'nk' => true,
        'nj' => true,
        'ns' => true,
        'nc' => true,
        'nz' => true,
        'ps' => true,
        'ks' => true,
        'ts' => true,
        'pt' => true,
        'kt' => true,
        'ft' => true,
        'lt' => true,
        'rt' => true,
        'rb' => true,
        'rd' => true,
        'rk' => true,
        'rm' => true,
        'rn' => true,
        'rp' => true,
        'rs' => true,
        'rj' => true,
        'lm' => true,
        'lp' => true,
        'lb' => true,
        'ld' => true,
        'lf' => true,
        'lg' => true,
        'ls' => true,
        'lv' => true,
        'mn' => true,
        'hm' => true,
        'ms' => true,
        'mt' => true,
        'mf' => true,
    ];

    /**
     * @return array{
     *     nonsense: bool,
     *     minimum: bool,
     *     nonsense_rules: array<int, string>,
     *     minimum_rules: array<int, string>,
     *     snippets: array<int, string>
     * }
     */
    public function inspect(string $field, string $text, string $titleText = ''): array
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return [
                'nonsense' => false,
                'minimum' => true,
                'nonsense_rules' => [],
                'minimum_rules' => ['Isian wajib belum lengkap.'],
                'snippets' => [],
            ];
        }

        $base = self::normalizeBase($trimmed, false);
        $lowerBase = mb_strtolower($base, 'UTF-8');
        $originalTokens = self::splitTokens($base);
        $tokens = array_map(static fn (string $token): string => mb_strtolower($token, 'UTF-8'), $originalTokens);

        $nonsenseRules = [];
        $snippets = [];

        $addNonsense = static function (string $rule, string $snippet = '') use (&$nonsenseRules, &$snippets): void {
            $nonsenseRules[$rule] = true;

            if ($snippet !== '') {
                $snippets[$snippet] = true;
            }
        };

        $symbolCount = preg_match_all('/[^\p{L}\p{N}\s]/u', $base) ?: 0;
        $alnumCount = preg_match_all('/[\p{L}\p{N}]/u', $base) ?: 0;

        if ($alnumCount === 0 && $symbolCount > 0) {
            $addNonsense('Isian berupa simbol atau karakter berulang.', self::snippet($lowerBase, 24));
        } elseif ($symbolCount >= 4 && ($symbolCount / max(1, $symbolCount + $alnumCount)) >= 0.6) {
            $symbolRun = self::longestSymbolRun($base);
            $addNonsense('Isian berupa simbol atau karakter berulang.', self::snippet($symbolRun !== '' ? $symbolRun : $lowerBase, 24));
        }

        if (preg_match('/([^\d\s])\1{3,}/u', $base, $runMatch) === 1) {
            $addNonsense('Mengandung pengulangan karakter berlebihan.', self::snippet((string) ($runMatch[0] ?? ''), 24));
        }

        foreach ($tokens as $index => $token) {
            $original = (string) ($originalTokens[$index] ?? $token);

            if ($this->hasKeyboardPattern($token)) {
                $addNonsense('Mengandung pola keyboard.', self::snippet($token, 40));
                continue;
            }

            if (self::isNumericToken($token)) {
                continue;
            }

            if ($this->isRepetitiveToken($token)) {
                $addNonsense('Mengandung pengulangan karakter berlebihan.', self::snippet($token, 40));
                continue;
            }

            if ($this->isGibberishToken($token, $original)) {
                $addNonsense('Mengandung rangkaian huruf acak.', self::snippet($token, 40));
            }
        }

        $placeholder = $this->detectPlaceholder($tokens);

        if ($placeholder !== null) {
            $addNonsense('Mengandung placeholder atau isian tanpa informasi.', self::snippet($placeholder, 60));
        }

        $repeated = $this->detectRepeatedTokens($tokens);

        if ($repeated !== null) {
            $addNonsense('Mengandung pengulangan kata tanpa informasi.', self::snippet($repeated, 60));
        }

        $minimumRules = $this->minimumIssues($field, $base, $tokens, $titleText);

        return [
            'nonsense' => $nonsenseRules !== [],
            'minimum' => $minimumRules !== [],
            'nonsense_rules' => array_keys($nonsenseRules),
            'minimum_rules' => $minimumRules,
            'snippets' => array_keys($snippets),
        ];
    }

    /**
     * @param array<int, string> $tokens
     * @return array<int, string>
     */
    private function minimumIssues(string $field, string $base, array $tokens, string $titleText): array
    {
        $rules = [];
        $alnum = preg_replace('/[^\p{L}\p{N}]+/u', '', $base) ?? '';
        $meaningfulTokens = array_values(array_filter(
            $tokens,
            static fn (string $token): bool => preg_match('/\p{L}{2,}/u', $token) === 1,
        ));

        if ($field === 'title') {
            if (mb_strlen($alnum, 'UTF-8') < 3 || $meaningfulTokens === []) {
                $rules[] = 'Judul Event terlalu pendek atau tidak memberikan informasi yang cukup.';
            }
        } elseif ($field === 'description') {
            if (
                mb_strlen($alnum, 'UTF-8') < 12
                || count($tokens) < 3
                || count($meaningfulTokens) < 3
            ) {
                $rules[] = 'Deskripsi Event terlalu pendek atau belum memberikan informasi yang cukup.';
            }

            $titleTokens = array_map(
                static fn (string $token): string => mb_strtolower($token, 'UTF-8'),
                self::splitTokens(self::normalizeBase(trim($titleText), false)),
            );
            $titleMeaningful = array_values(array_filter(
                $titleTokens,
                static fn (string $token): bool => preg_match('/\p{L}{2,}/u', $token) === 1,
            ));

            if ($titleMeaningful !== [] && $meaningfulTokens !== []) {
                $extraTokens = array_diff($meaningfulTokens, $titleMeaningful);

                if ($extraTokens === []) {
                    $rules[] = 'Deskripsi Event hanya mengulang judul dan belum menjelaskan kegiatan.';
                }
            }
        }

        return array_values(array_unique($rules));
    }

    /**
     * @param array<int, string> $tokens Token lowercase alfanumerik.
     */
    private function detectPlaceholder(array $tokens): ?string
    {
        if ($tokens === []) {
            return null;
        }

        $folded = array_map(static function (string $token): string {
            $token = strtr($token, [
                '4' => 'a',
                '3' => 'e',
                '1' => 'i',
                '0' => 'o',
                '5' => 's',
                '7' => 't',
            ]);
            $token = preg_replace('/[^\p{L}\p{N}]+/u', '', $token) ?? $token;

            return preg_replace('/(.)\1+/u', '$1', $token) ?? $token;
        }, $tokens);

        $folded = array_values(array_filter($folded, static fn (string $token): bool => $token !== ''));
        $phrase = implode(' ', $folded);

        if ($folded === [] || in_array($phrase, self::PLACEHOLDER_PHRASES, true)) {
            return $phrase !== '' ? $phrase : null;
        }

        $placeholderCount = 0;

        foreach ($folded as $token) {
            if (isset(self::PLACEHOLDER_WORDS[$token])) {
                $placeholderCount++;
            }
        }

        if ($placeholderCount === 0) {
            return null;
        }

        $allFiller = true;

        foreach ($folded as $token) {
            if (!isset(self::PLACEHOLDER_WORDS[$token]) && !isset(self::FILLER_WORDS[$token])) {
                $allFiller = false;
                break;
            }
        }

        if ($allFiller) {
            return $phrase;
        }

        if ($placeholderCount >= 2 && ($placeholderCount / count($folded)) >= 0.6) {
            return $phrase;
        }

        return null;
    }

    /**
     * @param array<int, string> $tokens
     */
    private function detectRepeatedTokens(array $tokens): ?string
    {
        $count = count($tokens);

        if ($count < 3) {
            return null;
        }

        $maxUnit = min(6, intdiv($count, 3));

        for ($unit = 1; $unit <= $maxUnit; $unit++) {
            if ($count % $unit !== 0) {
                continue;
            }

            $repeats = intdiv($count, $unit);

            if ($repeats < 3) {
                continue;
            }

            $unitTokens = array_slice($tokens, 0, $unit);
            $matches = true;

            for ($index = 0; $index < $count; $index++) {
                if ($tokens[$index] !== $unitTokens[$index % $unit]) {
                    $matches = false;
                    break;
                }
            }

            if ($matches) {
                return implode(' ', $unitTokens);
            }
        }

        $counts = array_count_values($tokens);
        arsort($counts);
        $topToken = (string) array_key_first($counts);
        $topCount = (int) reset($counts);

        if ($topCount >= 3 && ($topCount / $count) >= 0.6) {
            return $topToken;
        }

        return null;
    }

    private function hasKeyboardPattern(string $token): bool
    {
        $letters = preg_replace('/[^\p{L}]+/u', '', $token) ?? '';
        $letters = mb_strtolower($letters, 'UTF-8');
        $lowerToken = mb_strtolower($token, 'UTF-8');

        foreach (self::KEYBOARD_WALKS as $walk) {
            if (str_contains($lowerToken, $walk) || str_contains($letters, $walk)) {
                return true;
            }
        }

        $length = mb_strlen($letters, 'UTF-8');

        if ($length < 4) {
            return false;
        }

        foreach (self::KEYBOARD_ROWS as $row) {
            $candidates = [$row, strrev($row)];

            foreach ($candidates as $candidate) {
                $rowLength = strlen($candidate);

                for ($start = 0; $start <= $rowLength - 4; $start++) {
                    $segment = substr($candidate, $start, 4);

                    if (str_contains($letters, $segment)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function isRepetitiveToken(string $token): bool
    {
        if (self::isNumericToken($token) || preg_match('/\d/', $token) === 1) {
            return false;
        }

        $chars = preg_split('//u', $token, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($chars)) {
            return false;
        }

        $length = count($chars);

        if ($length < 4) {
            return false;
        }

        if (count(array_unique($chars)) === 1) {
            return true;
        }

        foreach ([1, 2, 3, 4] as $unitLength) {
            if ($length < $unitLength * 3) {
                continue;
            }

            $unit = array_slice($chars, 0, $unitLength);
            $matches = true;

            foreach ($chars as $index => $char) {
                if ($char !== $unit[$index % $unitLength]) {
                    $matches = false;
                    break;
                }
            }

            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isGibberishToken(string $token, string $original): bool
    {
        // Hanya token huruf Latin yang dinilai; aksara lain tidak dianggap acak.
        if (preg_match('/^[a-z]{5,}$/', $token) !== 1) {
            return false;
        }

        $length = mb_strlen($token, 'UTF-8');
        $upper = mb_strtoupper($original, 'UTF-8');

        // Singkatan resmi dan nama komunitas berhuruf kapital pendek tidak dinilai acak.
        if ($original === $upper && $length <= 6) {
            return false;
        }

        $chars = preg_split('//u', $token, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($chars) || $chars === []) {
            return false;
        }

        $length = count($chars);
        $vowelCount = 0;
        $maxConsonantRun = 0;
        $currentRun = 0;

        foreach ($chars as $char) {
            if (str_contains('aeiouy', $char)) {
                $vowelCount++;
                $currentRun = 0;
            } else {
                $currentRun++;
                $maxConsonantRun = max($maxConsonantRun, $currentRun);
            }
        }

        if ($vowelCount === 0) {
            return true;
        }

        $commonBigrams = 0;

        for ($index = 0; $index < $length - 1; $index++) {
            $pair = $chars[$index] . $chars[$index + 1];

            if ($this->isCommonBigram($pair)) {
                $commonBigrams++;
            }
        }

        $bigramRatio = $commonBigrams / max(1, $length - 1);
        $score = 0;

        if (($vowelCount / $length) < 0.2) {
            $score++;
        }

        if ($maxConsonantRun >= 6) {
            $score++;
        }

        if ($bigramRatio < 0.5) {
            $score++;
        }

        return $score >= 2;
    }

    private function isCommonBigram(string $pair): bool
    {
        if (preg_match('/[aeiouy]/', $pair) === 1) {
            return true;
        }

        return isset(self::COMMON_CONSONANT_BIGRAMS[$pair]);
    }

    private static function isNumericToken(string $token): bool
    {
        return preg_match('/^[0-9]+$/', $token) === 1;
    }

    private static function longestSymbolRun(string $base): string
    {
        $runs = preg_split('/[\p{L}\p{N}\s]+/u', $base, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($runs) || $runs === []) {
            return '';
        }

        usort($runs, static fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

        return (string) $runs[0];
    }

    private static function normalizeBase(string $text, bool $lowercase): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);

            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        $text = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $text = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);

        return $lowercase ? mb_strtolower($text, 'UTF-8') : $text;
    }

    /**
     * @return array<int, string>
     */
    private static function splitTokens(string $text): array
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return is_array($tokens) ? array_values(array_map('strval', $tokens)) : [];
    }

    private static function snippet(string $value, int $limit): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        return mb_strlen($value, 'UTF-8') > $limit
            ? mb_substr($value, 0, $limit, 'UTF-8') . '…'
            : $value;
    }
}
