<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Dilempar ketika validasi input gagal.
 * Application menangkapnya, menyimpan pesan ke session, lalu mengarahkan kembali.
 */
final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors
     * @param array<string, mixed>  $input
     */
    public function __construct(
        private readonly array $errors,
        private readonly array $input
    ) {
        parent::__construct('Data yang dikirim tidak valid.');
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
    public function input(): array
    {
        return $this->input;
    }
}
