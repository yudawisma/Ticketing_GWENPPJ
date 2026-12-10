<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipe'        => 'required|in:kendala,permintaan',
            'category_id' => 'required|exists:categories,id',
            'judul'       => 'required|string|max:120',
            'lokasi'      => 'nullable|string|max:100',
            'prioritas'   => 'required|in:rendah,normal,tinggi,mendesak',
            'deskripsi'   => 'required|string|min:10',
        ];
    }
}