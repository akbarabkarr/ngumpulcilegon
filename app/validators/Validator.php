<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validator server-side sederhana.
 *
 * Contoh:
 * $validator = new Validator($data, [
 *     'name' => 'required|string|max:120',
 *     'email' => 'required|email',
 *     'quota' => 'integer|min:1',
 * ]);
 * if (!$validator->validate()) { $errors = $validator->errors(); }
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
    ) {
    }

    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $ruleString) {
            $value = $this->data[$field] ?? null;
            $rules = explode('|', $ruleString);

            $isRequired = in_array('required', $rules, true);

            if (!$isRequired && ($value === null || $value === '')) {
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);

                if (!$this->applyRule($field, $name, $parameter, $value)) {
                    break;
                }
            }
        }

        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        return array_intersect_key($this->data, $this->rules);
    }

    private function applyRule(string $field, string $rule, ?string $parameter, mixed $value): bool
    {
        $valid = match ($rule) {
            'required' => $value !== null && $value !== '',
            'string' => is_string($value),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'numeric' => is_numeric($value),
            'boolean' => in_array($value, [true, false, 0, 1, '0', '1'], true),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false,
            'date' => is_string($value) && strtotime($value) !== false,
            'max' => $this->checkMax($value, (int) $parameter),
            'min' => $this->checkMin($value, (int) $parameter),
            'in' => in_array((string) $value, explode(',', (string) $parameter), true),
            'confirmed' => $value === ($this->data[$field . '_confirmation'] ?? null),
            default => true,
        };

        if (!$valid) {
            $this->errors[$field] = $this->message($field, $rule, $parameter);

            return false;
        }

        return true;
    }

    private function checkMax(mixed $value, int $max): bool
    {
        if (is_string($value)) {
            return mb_strlen($value) <= $max;
        }

        return is_numeric($value) && (float) $value <= $max;
    }

    private function checkMin(mixed $value, int $min): bool
    {
        if (is_string($value)) {
            return mb_strlen($value) >= $min;
        }

        return is_numeric($value) && (float) $value >= $min;
    }

    private function message(string $field, string $rule, ?string $parameter): string
    {
        return match ($rule) {
            'required' => $field . ' wajib diisi.',
            'string' => $field . ' harus berupa teks.',
            'integer' => $field . ' harus berupa bilangan bulat.',
            'numeric' => $field . ' harus berupa angka.',
            'boolean' => $field . ' harus bernilai ya atau tidak.',
            'email' => $field . ' harus berupa alamat email yang valid.',
            'url' => $field . ' harus berupa URL yang valid.',
            'date' => $field . ' harus berupa tanggal yang valid.',
            'max' => $field . ' maksimal ' . $parameter . ' karakter.',
            'min' => $field . ' minimal ' . $parameter . ' karakter.',
            'in' => $field . ' memiliki nilai yang tidak diizinkan.',
            'confirmed' => $field . ' tidak cocok dengan konfirmasi.',
            default => $field . ' tidak valid.',
        };
    }
}
