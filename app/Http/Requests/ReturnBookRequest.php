<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'barcode' => ['required', 'string', 'max:32'],
            'return_condition' => ['required', 'in:good,damaged,lost'],
            'extra_damage_fine' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'barcode.required' => 'Scan atau masukkan barcode eksemplar buku terlebih dahulu.',
            'return_condition.required' => 'Pilih kondisi fisik buku saat dikembalikan.',
            'return_condition.in' => 'Kondisi pengembalian tidak valid.',
            'extra_damage_fine.integer' => 'Nominal denda tambahan harus berupa angka.',
            'extra_damage_fine.min' => 'Nominal denda tidak boleh negatif.',
        ];
    }
}
