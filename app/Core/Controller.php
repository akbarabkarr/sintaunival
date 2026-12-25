<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controller dasar: menyediakan helper view, JSON, redirect, dan validasi.
 */
abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): Response
    {
        $data['currentUser'] ??= Auth::user();

        return Response::html(View::render($view, $data, $layout));
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function back(string $fallback = '/'): Response
    {
        return Response::back(url($fallback));
    }

    /**
     * Memvalidasi input dan mengembalikan hanya field yang memiliki aturan.
     * Melempar ValidationException bila gagal.
     *
     * @param array<string, string> $rules
     * @return array<string, mixed>
     */
    protected function validate(Request $request, array $rules): array
    {
        $input = $request->all();

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                $input[$key] = trim($value);
            }
        }

        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $input);
        }

        return $validator->validated();
    }
}
