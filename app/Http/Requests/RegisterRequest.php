<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\UsiaAnakMaksimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => User::normalizeEmail($this->input('email'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email:rfc',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $role = $this->input('role');
                    if (! is_string($role) || ! is_string($value)) {
                        return;
                    }

                    $exists = User::query()
                        ->where('role', $role)
                        ->whereNormalizedEmail($value)
                        ->exists();

                    if ($exists) {
                        $fail('Email sudah digunakan.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'role' => ['required', 'in:orang_tua,kader'],
            // SKPL §5.4.3: wilayah wajib apabila role=kader; harus terdaftar
            // di master wilayahs (Fase 2, ejaan baku untuk agregat desa).
            'wilayah_posyandu' => ['nullable', 'string', 'max:100', 'required_if:role,kader', 'exists:wilayahs,nama'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            // consent dicek eksplisit di controller agar false -> 400 CONSENT_REQUIRED.
            'consent_approved' => ['required', 'boolean'],

            // Onboarding opsional: data anak/pertumbuhan ikut registrasi agar
            // tersimpan di server, bukan hanya localStorage perangkat.
            'anak' => ['nullable', 'array'],
            'anak.nama' => ['required_with:anak', 'string', 'max:100'],
            'anak.tanggal_lahir' => ['required_with:anak', 'date', 'before_or_equal:today', new UsiaAnakMaksimal],
            'anak.jenis_kelamin' => ['required_with:anak', 'in:L,P'],
            'anak.alamat' => ['nullable', 'string', 'max:500'],
            'anak.pantangan' => ['sometimes', 'array', 'max:50'],
            'anak.pantangan.*.bahan_id' => ['nullable', 'uuid', 'exists:bahan_makanans,id'],
            'anak.pantangan.*.alergen' => ['nullable', 'string', 'max:50'],
            'anak.pantangan.*.jenis' => ['sometimes', 'in:ALERGI,PANTANGAN'],

            'pertumbuhan' => ['nullable', 'array'],
            'pertumbuhan.berat_badan_kg' => ['required_with:pertumbuhan', 'numeric', 'min:0.5', 'max:40'],
            'pertumbuhan.tinggi_badan_cm' => ['required_with:pertumbuhan', 'numeric', 'min:30', 'max:150'],
            'pertumbuhan.tanggal_ukur' => ['required_with:pertumbuhan', 'date', 'before_or_equal:today'],
            'pertumbuhan.posisi_ukur' => ['nullable', 'in:terlentang,berdiri'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $anak = $this->input('anak');
            $pertumbuhan = $this->input('pertumbuhan');

            if ($pertumbuhan !== null && $pertumbuhan !== [] && ($anak === null || $anak === [])) {
                $validator->errors()->add(
                    'pertumbuhan',
                    'Data pertumbuhan memerlukan data anak.'
                );
            }

            $pantangan = $this->input('anak.pantangan', []);
            if (! is_array($pantangan)) {
                return;
            }

            foreach ($pantangan as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if (blank($item['bahan_id'] ?? null) && blank($item['alergen'] ?? null)) {
                    $validator->errors()->add(
                        "anak.pantangan.{$index}",
                        'Isi bahan atau nama alergen pada setiap pantangan.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah digunakan.',
            'password.regex' => 'Password minimal 8 karakter dengan kombinasi huruf dan angka.',
            'wilayah_posyandu.required_if' => 'Wilayah posyandu wajib diisi untuk peran kader.',
            'wilayah_posyandu.exists' => 'Wilayah posyandu tidak terdaftar. Pilih dari daftar resmi desa.',
            'consent_approved.boolean' => 'Persetujuan pengolahan data wajib disetujui.',
        ];
    }
}
