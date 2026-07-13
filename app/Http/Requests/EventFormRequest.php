<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class EventFormRequest extends FormRequest
{
    /**
     * Task 3.4: Authorize Method
     * Pastikan hanya user dengan role admin yang boleh mengakses.
     */
    public function authorize(): bool
    {
        // Mengecek apakah user sudah login DAN memiliki role 'admin'
        return Auth::check() && Auth::user()->role === 'admin';
    }

    /**
     * Task 3.2: Define Validation Rules
     */
    public function rules(): array
    {
        return [
            // Rules untuk Event
            'judul'         => 'required|string|max:255',
            'deskripsi'     => 'required|string',
            'lokasi'        => 'required|string|max:255',
            'kategori_id'   => 'required|exists:kategoris,id',
            'tanggal_waktu' => 'required|date|after:now',
            'gambar'        => 'nullable|image|mimes:jpg,jpeg,png|max:2048',

            // Rules untuk Tikets (array)
            'tikets'        => 'required|array|min:1',
            'tikets.*.tipe'  => 'required|in:reguler,premium',
            'tikets.*.harga' => 'required|numeric|min:0',
            'tikets.*.stok'  => 'required|integer|min:0',
            'tikets.*.id'    => 'nullable|exists:tikets,id', // Digunakan saat update tiket lama
        ];
    }

    /**
     * Task 3.3: Define Custom Messages
     * Tambahkan custom error messages dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            // Pesan error Event
            'judul.required'         => 'Judul event wajib diisi.',
            'judul.string'           => 'Judul event harus berupa teks.',
            'judul.max'              => 'Judul event maksimal 255 karakter.',
            'deskripsi.required'     => 'Deskripsi event wajib diisi.',
            'deskripsi.string'       => 'Deskripsi event harus berupa teks.',
            'lokasi.required'        => 'Lokasi event wajib diisi.',
            'lokasi.string'          => 'Lokasi event harus berupa teks.',
            'lokasi.max'             => 'Lokasi event maksimal 255 karakter.',
            'kategori_id.required'   => 'Kategori event wajib dipilih.',
            'kategori_id.exists'     => 'Kategori yang dipilih tidak valid.',
            'tanggal_waktu.required' => 'Tanggal dan waktu event wajib diisi.',
            'tanggal_waktu.date'     => 'Format tanggal dan waktu tidak valid.',
            'tanggal_waktu.after'    => 'Tanggal dan waktu event harus setelah waktu sekarang.',
            'gambar.image'           => 'File harus berupa gambar.',
            'gambar.mimes'           => 'Format gambar harus jpg, jpeg, atau png.',
            'gambar.max'             => 'Ukuran gambar maksimal adalah 2MB.',

            // Pesan error Tikets (Array)
            'tikets.required'        => 'Minimal harus ada satu tiket yang ditambahkan.',
            'tikets.array'           => 'Data tiket harus berupa list/array.',
            'tikets.min'             => 'Minimal harus memasukkan 1 tiket.',
            'tikets.*.tipe.required' => 'Tipe tiket wajib dipilih.',
            'tikets.*.tipe.in'       => 'Tipe tiket harus reguler atau premium.',
            'tikets.*.harga.required'=> 'Harga tiket wajib diisi.',
            'tikets.*.harga.numeric' => 'Harga tiket harus berupa angka.',
            'tikets.*.harga.min'     => 'Harga tiket tidak boleh kurang dari 0.',
            'tikets.*.stok.required' => 'Stok tiket wajib diisi.',
            'tikets.*.stok.integer'  => 'Stok tiket harus berupa angka bulat.',
            'tikets.*.stok.min'      => 'Stok tiket tidak boleh kurang dari 0.',
            'tikets.*.id.exists'     => 'ID tiket yang akan diupdate tidak valid.',
        ];
    }
}