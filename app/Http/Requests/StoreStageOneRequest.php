<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStageOneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'party_size' => ['required', 'integer', 'min:1'],
            'date'       => ['required', 'date', 'after_or_equal:today'],
            'time'       => ['required', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'party_size.required'   => 'Jumlah tamu wajib diisi.',
            'party_size.integer'    => 'Jumlah tamu harus berupa angka.',
            'party_size.min'        => 'Jumlah tamu minimal 1 orang.',
            'date.required'         => 'Tanggal reservasi wajib diisi.',
            'date.date'             => 'Format tanggal tidak valid.',
            'date.after_or_equal'   => 'Tanggal reservasi tidak boleh tanggal yang sudah lewat.',
            'time.required'         => 'Waktu reservasi wajib diisi.',
            'time.date_format'      => 'Format waktu tidak valid (HH:MM).',
        ];
    }
}