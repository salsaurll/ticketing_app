@extends('layouts.admin_layouts')

@section('content')
<div class="container mx-auto p-6 space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-800">Manajemen Event</h1>
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary">Tambah Event</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success shadow-lg">
            <div><span>{{ session('success') }}</span></div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-error shadow-lg">
            <div><span>{{ session('error') }}</span></div>
        </div>
    @endif

    <div class="card bg-base-100 shadow-xl p-4">
        <form action="{{ route('admin.events.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="label"><span class="label-text">Cari</span></label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Judul atau lokasi..." class="input input-bordered w-full">
            </div>
            <div>
                <label class="label"><span class="label-text">Kategori</span></label>
                <select name="kategori_id" class="select select-bordered w-full">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" {{ request('kategori_id') == $kategori->id ? 'selected' : '' }}>{{ $kategori->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label"><span class="label-text">Urutkan Tanggal</span></label>
                <select name="sort" class="select select-bordered w-full">
                    <option value="asc" {{ request('sort', 'asc') == 'asc' ? 'selected' : '' }}>Terdekat (Asc)</option>
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terjauh (Desc)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-info flex-1">Filter</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <form action="{{ route('admin.events.bulkDelete') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua event yang dipilih?')">
        @csrf
        @method('DELETE')

        <div class="flex justify-start mb-4">
            <button type="submit" class="btn btn-error btn-sm text-white shadow">
                🗑️ Hapus Massal yang Dipilih
            </button>
        </div>

        <div class="overflow-x-auto card bg-base-100 shadow-xl">
            <table class="table w-full">
                <thead>
                    <tr>
                        <th class="w-12">
                            <input type="checkbox" id="select-all" class="checkbox checkbox-primary checkbox-sm">
                        </th>
                        <th>Gambar</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Tanggal & Waktu</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="{{ $event->id }}" class="event-checkbox checkbox checkbox-sm">
                        </td>
                        <td>
                            @if(filter_var($event->gambar, FILTER_VALIDATE_URL))
                                <img src="{{ $event->gambar }}" alt="{{ $event->judul }}" class="w-16 h-16 object-cover rounded-lg shadow">
                            @elseif($event->gambar && $event->gambar !== 'konser.jpg' && Storage::disk('public')->exists($event->gambar))
                                <img src="{{ asset('storage/' . $event->gambar) }}" alt="{{ $event->judul }}" class="w-16 h-16 object-cover rounded-lg shadow">
                            @else
                                <img src="{{ asset('storage/konser.jpg') }}" 
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?q=80&w=200&auto=format&fit=crop';" 
                                     alt="{{ $event->judul }}" 
                                     class="w-16 h-16 object-cover rounded-lg shadow">
                            @endif
                        </td>
                        <td class="font-bold">{{ $event->judul }}</td>
                        <td>{{ $event->kategori->nama ?? '-' }}</td>
                        <td>{{ $event->tanggal_waktu->format('d M Y, H:i') }}</td>
                        <td>{{ $event->lokasi }}</td>
                        <td>
                            @if($event->status === 'Upcoming')
                                <span class="badge badge-success text-white">Upcoming</span>
                            @elseif($event->status === 'Ongoing')
                                <span class="badge badge-warning text-white">Ongoing</span>
                            @else
                                <span class="badge badge-ghost">Completed</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-2 items-center">
                                <a href="{{ route('events.show', $event->id) }}" target="_blank" class="btn btn-xs btn-ghost">View</a>
                                <a href="{{ route('admin.events.edit', $event->id) }}" class="btn btn-xs btn-warning">Edit</a>
                                
                                <form action="{{ route('admin.events.clone', $event->id) }}" method="POST" class="inline" onsubmit="return confirm('Duplikat data event ini?')">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-success text-white">👯 Clone</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4">Tidak ada data event ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form> 
    
    <div class="flex justify-center mt-4">
        {{ $events->appends(request()->except('page'))->links() }}
    </div>
</div>

<script>
    document.getElementById('select-all').addEventListener('click', function(event) {
        let checkboxes = document.querySelectorAll('.event-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = event.target.checked;
        });
    });
</script>
@endsection