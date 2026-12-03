<?php
namespace App\Http\Requests;

use App\Models\Setting;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->email)),
            'identity_number' => trim((string) $this->identity_number),
            'name' => trim((string) $this->name),
        ]);
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['mahasiswa', 'dosen', 'staff'])],
            'name' => ['required', 'string', 'max:120'],
            'identity_number' => [
                'required', 'string', 'max:32',
                Rule::unique('users', 'identity_number')->where('role', $this->role),
            ],
            'email' => [
                'required', 'email', 'max:160', 'unique:users,email',
                function ($attribute, $value, $fail) {
                    if (! $this->domainDiizinkan($value)) {
                        $fail('Gunakan email kampus (@' . implode(', @', $this->domains()) . ').');
                    }
                },
            ],
            'password' => ['required', 'string', new StrongPassword],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Pilih peran Anda.',
            'role.in' => 'Peran tidak valid.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 120 karakter.',
            'identity_number.required' => 'NIM/NIDN/NIP wajib diisi.',
            'identity_number.unique' => 'ID ini sudah terdaftar.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Privasi.',
        ];
    }

    private function domains(): array
    {
        $domains = json_decode(Setting::get('allowed_email_domains', '["bsi.ac.id"]'), true);

        return $domains ?: ['bsi.ac.id'];
    }

    private function domainDiizinkan(string $email): bool
    {
        $domain = Str::after($email, '@');

        foreach ($this->domains() as $d) {
            if ($domain === $d || str_ends_with($domain, '.' . $d)) {
                return true;
            }
        }

        return false;
    }
}