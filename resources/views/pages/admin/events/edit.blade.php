@extends('layouts.admin_layouts')

@section('content')
<div class="container mx-auto p-6 max-w-4xl space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.events.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        <h1 class="text-2xl font-bold text-gray-800">Edit Event</h1>
    </div>

    @if($hasSales)
        <div class="alert alert-warning shadow-lg bg-amber-100 text-amber-800 border-amber-300">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                <span><strong>Peringatan:</strong> Event ini sudah memiliki penjualan tiket. Beberapa field tidak dapat diubah (seperti tanggal & waktu atau penghapusan tiket).</span>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error shadow-lg">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.events.update', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        
        <div class="card bg-base-100 shadow-xl p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-2">
                <label class="block"><span class="text-sm font-medium">Judul Event *</span></label>
                <input type="text" name="judul" value="{{ old('judul', $event->judul) }}" class="input input-bordered w-full" required>
            </div>

            <div class="space-y-2">
                <label class="block"><span class="text-sm font-medium">Kategori Dropdown *</span></label>
                <select name="kategori_id" class="select select-bordered w-full" required>
                    @foreach($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" {{ old('kategori_id', $event->kategori_id) == $kategori->id ? 'selected' : '' }}>{{ $kategori->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label class="block"><span class="text-sm font-medium">Lokasi *</span></label>
                <input type="text" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" class="input input-bordered w-full" required>
            </div>

            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium">Tanggal & Waktu *</span>
                    @if($hasSales) <span class="badge badge-warning text-xs">Readonly - Terjual</span> @endif
                </label>
                <input type="datetime-local" name="tanggal_waktu" 
                       value="{{ old('tanggal_waktu', $event->tanggal_waktu ? $event->tanggal_waktu->format('Y-m-d\TH:i') : '') }}" 
                       class="input input-bordered w-full" required {{ $hasSales ? 'readonly' : '' }}>
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="block"><span class="text-sm font-medium">Gambar</span> <span class="text-gray-400 text-xs">(Kosongkan jika tidak ingin mengubah gambar)</span></label>
                <input type="file" name="gambar" id="gambarInput" class="file-input file-input-bordered w-full">
                
                <div class="flex gap-4 mt-2">
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Gambar Saat Ini:</p>
                        @if(filter_var($event->gambar, FILTER_VALIDATE_URL))
                            <img src="{{ $event->gambar }}" alt="{{ $event->judul }}" class="w-32 h-32 object-cover rounded-lg border shadow-sm">
                        @elseif($event->gambar && $event->gambar !== 'konser.jpg' && Storage::disk('public')->exists($event->gambar))
                            <img src="{{ asset('storage/' . $event->gambar) }}" alt="{{ $event->judul }}" class="w-32 h-32 object-cover rounded-lg border shadow-sm">
                        @else
                            <img src="{{ asset('storage/konser.jpg') }}" 
                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?q=80&w=200&auto=format&fit=crop';" 
                                 alt="{{ $event->judul }}" 
                                 class="w-32 h-32 object-cover rounded-lg border shadow-sm">
                        @endif
                    </div>
                    <div id="previewContainer" class="hidden">
                        <p class="text-xs text-gray-500 mb-1">Preview Gambar Baru:</p>
                        <img id="imagePreview" src="#" alt="Preview" class="w-32 h-32 object-cover rounded-lg border shadow-sm">
                    </div>
                </div>
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="block"><span class="text-sm font-medium">Deskripsi *</span></label>
                <textarea name="deskripsi" rows="4" class="textarea textarea-bordered w-full" required>{{ old('deskripsi', $event->deskripsi) }}</textarea>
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

        <button type="submit" class="btn btn-primary w-full">Perbarui Event</button>
    </form>
</div>

<script>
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

    let ticketIndex = 0;
    const container = document.getElementById('ticketsContainer');
    const hasSalesGlobal = @json($hasSales);

    function createTicketCard(index, data = null) {
        const card = document.createElement('div');
        card.className = "card bg-base-200 p-4 relative border border-gray-300 ticket-card";
        card.id = `ticket-card-${index}`;

        // Kondisi jika tiket lama sudah punya penjualan atau global sales true
        const isReadonlyDelete = hasSalesGlobal; 

        card.innerHTML = `
            <input type="hidden" name="tikets[${index}][id]" value="${data ? data.id : ''}">
            <div class="flex justify-between items-center mb-2 border-b pb-2">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-sm text-gray-700">Tiket #${index + 1}</span>
                    ${isReadonlyDelete ? '<span class="badge badge-warning text-xs">Sudah Terjual / Lock</span>' : ''}
                </div>
                ${!isReadonlyDelete ? `<button type="button" class="btn btn-error btn-xs text-white" onclick="removeTicketCard(${index})">Hapus</button>` : ''}
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Tipe Tiket *</span></label>
                    <select name="tikets[${index}][tipe]" class="select select-bordered w-full" required>
                        <option value="reguler" ${data && data.tipe === 'reguler' ? 'selected' : ''}>Reguler</option>
                        <option value="premium" ${data && data.tipe === 'premium' ? 'selected' : ''}>Premium</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Harga *</span></label>
                    <input type="number" name="tikets[${index}][harga]" value="${data ? data.harga : '0'}" min="0" class="input input-bordered w-full" required>
                </div>
                <div class="space-y-2">
                    <label class="block"><span class="text-sm font-medium">Stok *</span></label>
                    <input type="number" name="tikets[${index}][stok]" value="${data ? data.stok : '0'}" min="0" class="input input-bordered w-full" required>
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

    // Pre-populate data tiket bawaan dari database
    document.addEventListener('DOMContentLoaded', () => {
        const existingTickets = @json($event->tikets);
        if (existingTickets.length > 0) {
            existingTickets.forEach(tiket => {
                createTicketCard(ticketIndex, tiket);
            });
        } else {
            createTicketCard(ticketIndex);
        }
    });
</script>
@endsection