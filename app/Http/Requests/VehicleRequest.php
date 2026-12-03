<?php
namespace App\Http\Requests;

use App\Support\Plate;
use Illuminate\Foundation\Http\FormRequest;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['plate_normalized' => Plate::normalize($this->plate_number)]);
    }

    public function rules(): array
    {
        return [
            'plate_number' => ['required', 'string', 'max:15'],
            'plate_normalized' => ['regex:/^[A-Z]{1,2}\d{1,4}[A-Z]{0,3}$/', 'unique:vehicles,plate_normalized'],
            'vehicle_type' => ['required', 'in:motor'],
            'stnk' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'plate_number.required' => 'Plat nomor wajib diisi.',
            'plate_normalized.regex' => 'Format plat tidak valid. Contoh: B 1234 ABC.',
            'plate_normalized.unique' => 'Plat ini sudah terdaftar.',
            'stnk.image' => 'File STNK harus berupa gambar.',
            'stnk.mimes' => 'File STNK harus JPG atau PNG.',
            'stnk.max' => 'Ukuran foto STNK maksimal 5 MB.',
        ];
    }
}