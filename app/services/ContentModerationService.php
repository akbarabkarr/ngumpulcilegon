<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ForbiddenWord;

/**
 * Moderasi konten otomatis untuk teks buatan pengguna.
 *
 * Urutan pemeriksaan:
 * 1. Kelengkapan kolom wajib.
 * 2. Normalisasi teks.
 * 3. Kata dan frasa terlarang.
 * 4. Teks acak atau tidak bermakna (Nonsense Content Detection).
 * 5. Kelayakan minimum informasi judul/deskripsi.
 */
final class ContentModerationService
{
    public const REASON_FORBIDDEN = 'forbidden';
    public const REASON_NONSENSE = 'nonsense';
    public const REASON_MINIMUM = 'minimum';

    public const REJECTION_MESSAGE = 'Event belum dapat diterbitkan karena terdapat kata atau kalimat yang tidak diperbolehkan dalam kebijakan konten NGUMPULCILEGON. Silakan periksa dan perbaiki konten event Anda.';

    public const NONSENSE_REJECTION_MESSAGE = 'Judul atau deskripsi event Anda belum dapat diterima karena terdeteksi sebagai teks acak atau tidak memberikan informasi yang jelas. Silakan gunakan nama event dan deskripsi yang menjelaskan kegiatan secara wajar.';

    public const MINIMUM_REJECTION_MESSAGE = 'Informasi event belum memenuhi ketentuan minimum NGUMPULCILEGON. Silakan lengkapi judul dan deskripsi event dengan informasi kegiatan yang jelas dan wajar.';

    private NonsenseContentDetector $nonsense;

    public function __construct(?NonsenseContentDetector $nonsense = null)
    {
        $this->nonsense = $nonsense ?? new NonsenseContentDetector();
    }

    /**
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            'title' => 'Judul Event',
            'description' => 'Deskripsi Event',
            'organizer_name' => 'Nama Penyelenggara',
            'organization_name' => 'Nama Komunitas/Penyelenggara',
            'location_name' => 'Nama Lokasi',
            'address' => 'Alamat Lokasi',
            'contact' => 'Kontak Penyelenggara',
            'participant_terms' => 'Syarat Peserta',
            'additional_info' => 'Informasi Tambahan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function reasonLabels(): array
    {
        return [
            self::REASON_FORBIDDEN => 'Kata/Frasa Terlarang',
            self::REASON_NONSENSE => 'Teks Acak/Tidak Bermakna',
            self::REASON_MINIMUM => 'Informasi Minimum',
        ];
    }

    /**
     * Bentuk normal dari frasa terlarang untuk disimpan dan dicocokkan.
     */
    public static function normalizePhrase(string $phrase): string
    {
        return implode(' ', self::tokens($phrase));
    }

    /**
     * Periksa sekumpulan kolom teks.
     *
     * @param array<string, string> $fields key kolom => teks
     * @return array{
     *     approved: bool,
     *     reason_type: ?string,
     *     message: string,
     *     matches: array<int, array{field: string, field_label: string, term: string}>,
     *     matched_terms: array<int, string>,
     *     matched_fields: array<string, array<int, string>>,
     *     field_errors: array<string, string>
     * }
     */
    public function moderateFields(array $fields): array
    {
        $labels = self::fieldLabels();

        // 1. Kelengkapan kolom wajib (pengaman tambahan bila dipanggil langsung).
        $missingErrors = [];

        foreach (['title', 'description'] as $requiredField) {
            if (trim((string) ($fields[$requiredField] ?? '')) === '') {
                $missingErrors[$requiredField] = ($labels[$requiredField] ?? $requiredField) . ' wajib diisi.';
            }
        }

        if ($missingErrors !== []) {
            $missingFields = [];

            foreach ($missingErrors as $field => $message) {
                $missingFields[(string) $field] = [$message];
            }

            return $this->result(
                false,
                self::REASON_MINIMUM,
                self::MINIMUM_REJECTION_MESSAGE,
                [],
                ['Isian wajib belum lengkap.'],
                $missingFields,
                $missingErrors,
            );
        }

        $words = ForbiddenWord::allForMatching();

        // 2-3. Pemeriksaan kata dan frasa terlarang pada seluruh kolom teks.
        $matches = [];
        $matchedTerms = [];
        $matchedFields = [];
        $fieldErrors = [];

        foreach ($fields as $fieldKey => $text) {
            $text = trim((string) $text);

            if ($text === '') {
                continue;
            }

            $terms = $this->findMatches($text, $words);

            if ($terms === []) {
                continue;
            }

            $label = $labels[$fieldKey] ?? $fieldKey;
            $matchedFields[$fieldKey] = $terms;
            $fieldErrors[$fieldKey] = $label . ' mengandung kata atau frasa yang tidak diperbolehkan.';

            foreach ($terms as $term) {
                $matches[] = [
                    'field' => $fieldKey,
                    'field_label' => $label,
                    'term' => $term,
                ];
                $matchedTerms[$term] = true;
            }
        }

        if ($matchedTerms !== []) {
            return $this->result(
                false,
                self::REASON_FORBIDDEN,
                self::REJECTION_MESSAGE,
                $matches,
                array_keys($matchedTerms),
                $matchedFields,
                $fieldErrors,
            );
        }

        // 4-5. Deteksi teks acak dan kelayakan minimum judul/deskripsi.
        $titleText = (string) ($fields['title'] ?? '');
        $nonsenseFields = [];
        $nonsenseErrors = [];
        $nonsenseMatches = [];
        $nonsenseTerms = [];
        $minimumFields = [];
        $minimumErrors = [];
        $minimumMatches = [];
        $minimumTerms = [];

        foreach (['title', 'description'] as $fieldKey) {
            $text = trim((string) ($fields[$fieldKey] ?? ''));

            if ($text === '') {
                continue;
            }

            $inspection = $this->nonsense->inspect($fieldKey, $text, $titleText);
            $fieldLabel = $labels[$fieldKey] ?? $fieldKey;

            if ($inspection['nonsense']) {
                $terms = array_values(array_unique(array_merge(
                    $inspection['snippets'],
                    $inspection['nonsense_rules'],
                )));
                $nonsenseFields[$fieldKey] = $terms;
                $nonsenseErrors[$fieldKey] = $fieldLabel . ' terdeteksi sebagai teks acak atau tidak bermakna. Gunakan '
                    . ($fieldKey === 'title' ? 'nama event' : 'deskripsi event')
                    . ' yang menjelaskan kegiatan secara wajar.';

                foreach ($terms as $term) {
                    $nonsenseTerms[$term] = true;
                    $nonsenseMatches[] = [
                        'field' => $fieldKey,
                        'field_label' => $fieldLabel,
                        'term' => $term,
                    ];
                }
            }

            if ($inspection['minimum']) {
                $rules = $inspection['minimum_rules'] !== []
                    ? $inspection['minimum_rules']
                    : ['Informasi ' . mb_strtolower($fieldLabel, 'UTF-8') . ' belum memenuhi ketentuan minimum.'];
                $minimumFields[$fieldKey] = $rules;
                $minimumErrors[$fieldKey] = implode(' ', $rules);

                foreach ($rules as $rule) {
                    $minimumTerms[$rule] = true;
                    $minimumMatches[] = [
                        'field' => $fieldKey,
                        'field_label' => $fieldLabel,
                        'term' => $rule,
                    ];
                }
            }
        }

        if ($nonsenseFields !== []) {
            return $this->result(
                false,
                self::REASON_NONSENSE,
                self::NONSENSE_REJECTION_MESSAGE,
                $nonsenseMatches,
                array_keys($nonsenseTerms),
                $nonsenseFields,
                $nonsenseErrors,
            );
        }

        if ($minimumFields !== []) {
            return $this->result(
                false,
                self::REASON_MINIMUM,
                self::MINIMUM_REJECTION_MESSAGE,
                $minimumMatches,
                array_keys($minimumTerms),
                $minimumFields,
                $minimumErrors,
            );
        }

        return $this->result(true, null, '', [], [], [], []);
    }

    /**
     * @param array<int, array{field: string, field_label: string, term: string}> $matches
     * @param array<int, string> $matchedTerms
     * @param array<string, array<int, string>> $matchedFields
     * @param array<string, string> $fieldErrors
     * @return array{
     *     approved: bool,
     *     reason_type: ?string,
     *     message: string,
     *     matches: array<int, array{field: string, field_label: string, term: string}>,
     *     matched_terms: array<int, string>,
     *     matched_fields: array<string, array<int, string>>,
     *     field_errors: array<string, string>
     * }
     */
    private function result(
        bool $approved,
        ?string $reasonType,
        string $message,
        array $matches,
        array $matchedTerms,
        array $matchedFields,
        array $fieldErrors,
    ): array {
        return [
            'approved' => $approved,
            'reason_type' => $approved ? null : $reasonType,
            'message' => $approved ? '' : $message,
            'matches' => $matches,
            'matched_terms' => array_values(array_unique($matchedTerms)),
            'matched_fields' => $matchedFields,
            'field_errors' => $fieldErrors,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $words
     * @return array<int, string>
     */
    private function findMatches(string $text, array $words): array
    {
        $stream = self::stream($text);

        if ($stream['text'] === '') {
            return [];
        }

        $found = [];

        foreach ($words as $word) {
            $phrase = trim((string) ($word['phrase'] ?? ''));
            $normalized = trim((string) ($word['normalized'] ?? ''));

            if ($normalized === '') {
                $normalized = self::normalizePhrase($phrase);
            }

            $keyStream = self::stream($normalized);
            $key = $keyStream['text'];

            if ($key === '' || mb_strlen($key, 'UTF-8') < 2) {
                continue;
            }

            $keyLength = mb_strlen($key, 'UTF-8');
            $offset = 0;
            $haystackLength = mb_strlen($stream['text'], 'UTF-8');

            while ($offset <= $haystackLength) {
                $position = mb_strpos($stream['text'], $key, $offset, 'UTF-8');

                if ($position === false) {
                    break;
                }

                $endPosition = $position + $keyLength - 1;

                if (!empty($stream['starts'][$position]) && !empty($stream['ends'][$endPosition])) {
                    $found[] = $phrase !== '' ? $phrase : $normalized;
                    break;
                }

                $offset = $position + 1;
            }
        }

        return $found;
    }

    /**
     * Normalisasi dasar: hapus karakter tak terlihat, huruf kecil, aksara
     * beraksen, variasi leet, lalu pecah per kata dan padatkan huruf ganda.
     *
     * @return array<int, string>
     */
    private static function tokens(string $text): array
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);

            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        $text = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $text = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, [
            '0' => 'o',
            '1' => 'i',
            '2' => 'z',
            '3' => 'e',
            '4' => 'a',
            '5' => 's',
            '6' => 'g',
            '7' => 't',
            '8' => 'b',
            '9' => 'g',
        ]);

        // Simbol yang lazim dipakai sebagai pengganti huruf di tengah kata.
        $text = preg_replace('/(?<=[a-z0-9])\@(?=[a-z0-9])/', 'a', $text) ?? $text;
        $text = preg_replace('/(?<=[a-z0-9])\$(?=[a-z0-9])/', 's', $text) ?? $text;
        $text = preg_replace('/(?<=[a-z0-9])!(?=[a-z0-9])/', 'i', $text) ?? $text;
        $text = preg_replace('/(?<=[a-z0-9])\|(?=[a-z0-9])/', 'i', $text) ?? $text;

        $rawTokens = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($rawTokens)) {
            return [];
        }

        $tokens = [];

        foreach ($rawTokens as $token) {
            $token = preg_replace('/(.)\1+/u', '$1', $token) ?? $token;

            if ($token !== '') {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    /**
     * Bentuk aliran huruf rapat tanpa pemisah, lengkap dengan penanda batas
     * awal/akhir kata supaya pencocokan tetap per kata atau frasa.
     *
     * @return array{text: string, starts: array<int, bool>, ends: array<int, bool>}
     */
    private static function stream(string $text): array
    {
        $tokens = self::tokens($text);
        $chars = [];
        $starts = [];
        $ends = [];

        foreach ($tokens as $token) {
            $tokenChars = preg_split('//u', $token, -1, PREG_SPLIT_NO_EMPTY);

            if (!is_array($tokenChars) || $tokenChars === []) {
                continue;
            }

            $lastIndex = count($tokenChars) - 1;

            foreach ($tokenChars as $index => $char) {
                $isStart = $index === 0;
                $isEnd = $index === $lastIndex;
                $previous = count($chars) - 1;

                if ($previous >= 0 && $chars[$previous] === $char) {
                    if ($isStart) {
                        $starts[$previous] = true;
                    }

                    if ($isEnd) {
                        $ends[$previous] = true;
                    }

                    continue;
                }

                $chars[] = $char;
                $starts[] = $isStart;
                $ends[] = $isEnd;
            }
        }

        return [
            'text' => implode('', $chars),
            'starts' => $starts,
            'ends' => $ends,
        ];
    }
}
