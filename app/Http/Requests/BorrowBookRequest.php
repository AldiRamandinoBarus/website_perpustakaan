<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BorrowBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'member_code' => ['required', 'string', 'exists:users,member_code'],
            'barcodes' => ['required', 'array', 'min:1', 'max:3'],
            'barcodes.*' => ['required', 'string', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'member_code.required' => 'Kode anggota wajib diisi terlebih dahulu.',
            'member_code.exists' => 'Kode anggota tidak ditemukan dalam sistem.',
            'barcodes.required' => 'Tambahkan minimal satu barcode buku yang akan dipinjam.',
            'barcodes.max' => 'Batas maksimal peminjaman adalah 3 buku aktif.',
            'barcodes.*.distinct' => 'Terdapat barcode duplikat dalam daftar peminjaman.',
        ];
    }
}
