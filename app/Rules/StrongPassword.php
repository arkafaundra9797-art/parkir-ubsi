<?php
namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        $kurang = [];

        if (mb_strlen($value) < 8) $kurang[] = 'minimal 8 karakter';
        if (! preg_match('/\p{Lu}/u', $value)) $kurang[] = 'huruf besar';
        if (! preg_match('/\p{Ll}/u', $value)) $kurang[] = 'huruf kecil';
        if (! preg_match('/\d/', $value)) $kurang[] = 'angka';
        if (! preg_match('/[^\p{L}\d]/u', $value)) $kurang[] = 'simbol';

        if ($kurang) {
            $fail('Kata sandi harus memuat: ' . implode(', ', $kurang) . '.');
        }
    }
}