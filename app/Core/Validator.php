<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validator input sederhana dengan pesan berbahasa Indonesia.
 *
 * Aturan yang didukung:
 * required, nullable, string, email, numeric, integer, min:n, max:n,
 * in:a,b,c, date, confirmed, unique:tabel,kolom, exists:tabel,kolom
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    private bool $ran = false;

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     */
    private function __construct(
        private readonly array $data,
        private readonly array $rules
    ) {
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     */
    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        $this->run();

        return $this->errors !== [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        $this->run();

        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        $this->run();

        $result = [];

        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $result[$field] = $this->data[$field];
            }
        }

        return $result;
    }

    private function run(): void
    {
        if ($this->ran) {
            return;
        }

        $this->ran = true;

        foreach ($this->rules as $field => $ruleString) {
            $rules = array_values(array_filter(explode('|', (string) $ruleString), static fn ($r) => $r !== ''));
            $value = $this->data[$field] ?? null;
            $isNullable = in_array('nullable', $rules, true);
            $isEmpty = $value === null || $value === '';

            if ($isEmpty && $isNullable) {
                continue;
            }

            if ($isEmpty && !in_array('required', $rules, true)) {
                continue;
            }

            foreach ($rules as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check((string) $field, $value, (string) $name, $parameter);

                if ($error !== null) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
        }
    }

    private function check(string $field, mixed $value, string $rule, ?string $parameter): ?string
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        $stringValue = is_scalar($value) ? trim((string) $value) : '';

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                    return "{$label} wajib diisi.";
                }
                break;

            case 'string':
                if (!is_string($value)) {
                    return "{$label} harus berupa teks.";
                }
                break;

            case 'email':
                if (filter_var($stringValue, FILTER_VALIDATE_EMAIL) === false) {
                    return "Format {$label} tidak valid.";
                }
                break;

            case 'numeric':
                if (!is_numeric($stringValue)) {
                    return "{$label} harus berupa angka.";
                }
                break;

            case 'integer':
                if (filter_var($stringValue, FILTER_VALIDATE_INT) === false) {
                    return "{$label} harus berupa bilangan bulat.";
                }
                break;

            case 'min':
                if (mb_strlen($stringValue) < (int) $parameter) {
                    return "{$label} minimal {$parameter} karakter.";
                }
                break;

            case 'max':
                if (mb_strlen($stringValue) > (int) $parameter) {
                    return "{$label} maksimal {$parameter} karakter.";
                }
                break;

            case 'in':
                $allowed = $parameter !== null ? explode(',', $parameter) : [];
                if (!in_array($stringValue, $allowed, true)) {
                    return "Pilihan {$label} tidak valid.";
                }
                break;

            case 'date':
                if (strtotime($stringValue) === false) {
                    return "Format {$label} tidak valid.";
                }
                break;

            case 'confirmed':
                if (($this->data[$field . '_confirmation'] ?? null) !== $value) {
                    return "Konfirmasi {$label} tidak cocok.";
                }
                break;

            case 'unique':
                [$table, $column, $ignore] = array_pad(explode(',', (string) $parameter), 3, null);
                if ($this->identifierValid($table) && $this->identifierValid($column)) {
                    $sql = "SELECT COUNT(*) AS total FROM `{$table}` WHERE `{$column}` = ?";
                    $parameters = [$stringValue];

                    if ($ignore !== null && $ignore !== '' && ctype_digit((string) $ignore)) {
                        $sql .= ' AND `id` <> ?';
                        $parameters[] = (int) $ignore;
                    }

                    $row = Database::instance()->selectOne($sql, $parameters);
                    if ((int) ($row['total'] ?? 0) > 0) {
                        return "{$label} sudah digunakan.";
                    }
                }
                break;

            case 'exists':
                [$table, $column] = array_pad(explode(',', (string) $parameter), 2, null);
                if ($this->identifierValid($table) && $this->identifierValid($column)) {
                    $row = Database::instance()->selectOne(
                        "SELECT COUNT(*) AS total FROM `{$table}` WHERE `{$column}` = ?",
                        [$stringValue]
                    );
                    if ((int) ($row['total'] ?? 0) === 0) {
                        return "{$label} yang dipilih tidak ditemukan.";
                    }
                }
                break;
        }

        return null;
    }

    private function identifierValid(?string $identifier): bool
    {
        return is_string($identifier) && preg_match('/^[A-Za-z0-9_]+$/', $identifier) === 1;
    }
}
