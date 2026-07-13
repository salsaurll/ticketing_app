@extends('layouts.admin_layouts')

@section('content')
<div class="container mx-auto p-6 max-w-4xl space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.events.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        <h1 class="text-2xl font-bold text-gray-800">Tambah Event Baru</h1>
    </div>

    @if ($errors->any())
        <div class="alert alert-error shadow-lg">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <div class="card bg-base-100 shadow-xl p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium">Judul Event</span>
                    <span class="text-error">*</span>
                </label>
                <input type="text" name="judul" value="{{ old('judul') }}" class="input input-bordered w-full" required>
            </div>

            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium">Kategori Dropdown</span>
                    <span class="text-error">*</span>
                </label>
                <select name="kategori_id" class="select select-bordered w-full" required>
                    <option value="" disabled selected>Pilih Kategori</option>
                    @foreach($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" {{ old('kategori_id') == $kategori->id ? 'selected' : '' }}>{{ $kategori->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium">Lokasi</span>
                    <span class="text-error">*</span>
                </label>
                <input type="text" name="lokasi" value="{{ old('lokasi') }}" class="input input-bordered w-full" required>
            </div>

            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium">Tanggal & Waktu</span>
                    <span class="text-error">*</span>
                </label>
                <input type="datetime-local" name="tanggal_waktu" value="{{ old('tanggal_waktu') }}" class="input input-bordered w-full" required>
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="block">
                    <span class="text-sm font-medium">Gambar</span>
                </label>
                <input type="file" name="gambar" id="gambarInput" class="file-input file-input-bordered w-full">
                <div id="previewContainer" class="hidden mt-2">
                    <p class="text-xs text-gray-500 mb-1">Preview Gambar:</p>
                    <img id="imagePreview" src="#" alt="Preview" class="w-32 h-32 object-cover rounded-lg border shadow-sm">
                </div>
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="block">
                    <span class="text-sm font-medium">Deskripsi</span>
                    <span class="text-error">*</span>
                </label>
                <textarea name="deskripsi" rows="4" class="textarea textarea-bordered w-full" required>{{ old('deskripsi') }}</textarea>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl p-6 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-bold">Daftar Tiket</h3>
                <button type="button" id="addTicketBtn" class="btn btn-secondary btn-sm">+ Tambah Tiket</button>
            </div>
            
            <div id="ticketsContainer" class="space-y-4">
                </div>
        </div>

        <button type="submit" class="btn btn-primary w-full">Simpan Event & Tiket</button>
    </form>
</div>

<script>
    // Image Preview Javascript
    document.getElementById('gambarInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('imagePreview').src = event.target.result;
                document.getElementById('previewContainer').classList.remove('hidden');
            }
            reader.readAsDataURL(file);
        }
    });

    // Dynamic Tickets Javascript
    let ticketIndex = 0;
    const container = document.getElementById('ticketsContainer');

    function createTicketCard(index) {
        const card = document.createElement('div');
        card.className = "card bg-base-200 p-4 relative border border-gray-300 ticket-card";
        card.id = `ticket-card-${index}`;
        card.innerHTML = `
            <div class="flex justify-between items-center mb-2 border-b pb-2">
                <span class="font-semibold text-sm text-gray-700">Tiket #${index + 1}</span>
                <button type="button" class="btn btn-error btn-xs text-white" onclick="removeTicketCard(${index})">Hapus</button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Tipe Tiket *</span></label>
                    <select name="tikets[${index}][tipe]" class="select select-bordered w-full" required>
                        <option value="reguler">Reguler</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Harga *</span></label>
                    <input type="number" name="tikets[${index}][harga]" min="0" class="input input-bordered w-full" required>
                </div>
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Stok *</span></label>
                    <input type="number" name="tikets[${index}][stok]" min="0" class="input input-bordered w-full" required>
                </div>
            </div>
        `;
        container.appendChild(card);
        ticketIndex++;
    }

    function removeTicketCard(index) {
        const cards = document.querySelectorAll('.ticket-card');
        if(cards.length > 1) {
            document.getElementById(`ticket-card-${index}`).remove();
        } else {
            alert('Minimal harus menyisakan 1 tiket!');
        }
    }

    document.getElementById('addTicketBtn').addEventListener('click', () => createTicketCard(ticketIndex));

    // Add 1 ticket by default
    document.addEventListener('DOMContentLoaded', () => {
        createTicketCard(ticketIndex);
    });
</script>
@endsection