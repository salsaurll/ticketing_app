<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Tiket;
use App\Http\Requests\EventFormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class EventController extends Controller
{
    /**
     * Task 4.1: EventController - Index Method (Admin/Dashboard List)
     */
    public function index(Request $request)
    {
        // 1. Load events dengan relationship kategori dan tikets
        $query = Event::with(['kategori', 'tikets']);

        // 2. Filter by kategori_id jika parameter ada
        if ($request->has('kategori_id') && $request->kategori_id != '') {
            $query->where('kategori_id', $request->kategori_id);
        }

        // 3. Search by judul atau lokasi jika parameter search ada
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        // 4. Sort by tanggal_waktu (default: asc)
        $sort = $request->get('sort', 'asc');
        $query->orderBy('tanggal_waktu', $sort);

        // 5. Paginate dengan 10 items per page
        $events = $query->paginate(10);

        $kategoris = Kategori::all();

        return view('pages.admin.events.index', compact('events', 'kategoris'));
    }

    /**
     * Task 4.2: EventController - Create
     */
    public function create()
    {
        $kategoris = Kategori::all();
        return view('pages.admin.events.create', compact('kategoris'));
    }

    /**
     * Task 4.2: EventController - Store
     */
    public function store(EventFormRequest $request)
    {
        // Validasi otomatis berjalan menggunakan EventFormRequest
        $data = $request->validated();

        // Handle image upload
        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        } else {
            $data['gambar'] = 'konser.jpg'; // Default fallback
        }

        // Cari user yang sedang login untuk mengisi user_id
        $data['user_id'] = auth()->id();

        // Create event
        $event = Event::create($data);

        // Create tickets (loop through $request->tikets)
        foreach ($request->tikets as $tiketData) {
            $event->tikets()->create([
                'tipe'  => $tiketData['tipe'],
                'harga' => $tiketData['harga'],
                'stok'  => $tiketData['stok'],
            ]);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event dan Tiket berhasil dibuat!');
    }

    /**
     * Task 4.3: EventController - Edit
     */
    public function edit(Event $event)
    {
        $kategoris = Kategori::all();
        $event->load('tikets');
        
        // Cek apakah event sudah memiliki penjualan
        $hasSales = $event->hasSales();

        return view('pages.admin.events.edit', compact('event', 'kategoris', 'hasSales'));
    }

    /**
     * Task 4.3: EventController - Update
     */
    public function update(EventFormRequest $request, Event $event)
    {
        $data = $request->validated();

        // Jika event sudah terjual (hasSales())
        if ($event->hasSales()) {
            // Tampilkan error jika tanggal_waktu berubah
            $tanggalLama = Carbon::parse($event->tanggal_waktu)->format('Y-m-d H:i');
            $tanggalBaru = Carbon::parse($request->tanggal_waktu)->format('Y-m-d H:i');
            
            if ($tanggalLama !== $tanggalBaru) {
                return redirect()->back()->withErrors(['tanggal_waktu' => 'Tanggal event tidak bisa diubah karena tiket sudah terjual.'])->withInput();
            }
        }

        // Handle image update
        if ($request->hasFile('gambar')) {
            // Hapus old image jika ada dan bukan default
            if ($event->gambar && $event->gambar !== 'konser.jpg' && Storage::disk('public')->exists($event->gambar)) {
                Storage::disk('public')->delete($event->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        }

        // Update event data
        $event->update($data);

        // Handle tickets
        $ticketIdsSent = collect($request->tikets)->pluck('id')->filter()->toArray();

        // 1. Delete removed tickets (hanya jika belum ada penjualan global/pada tiket itu)
        if (!$event->hasSales()) {
            $event->tikets()->whereNotIn('id', $ticketIdsSent)->delete();
        }

        foreach ($request->tikets as $tiketData) {
            if (isset($tiketData['id']) && $tiketData['id'] != '') {
                // 2. Update existing tickets
                $event->tikets()->where('id', $tiketData['id'])->update([
                    'tipe'  => $tiketData['tipe'],
                    'harga' => $tiketData['harga'],
                    'stok'  => $tiketData['stok'],
                ]);
            } else {
                // 3. Create new tickets
                $event->tikets()->create([
                    'tipe'  => $tiketData['tipe'],
                    'harga' => $tiketData['harga'],
                    'stok'  => $tiketData['stok'],
                ]);
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diperbarui!');
    }

    /**
     * Task 4.4: EventController - Destroy
     */
    public function destroy(Event $event)
    {
        // Cek apakah event memiliki penjualan
        if ($event->hasSales()) {
            return redirect()->back()->with('error', 'Event tidak bisa dihapus karena sudah ada tiket yang terjual!');
        }

        // Hapus image dari storage (jika bukan default)
        if ($event->gambar && $event->gambar !== 'konser.jpg' && Storage::disk('public')->exists($event->gambar)) {
            Storage::disk('public')->delete($event->gambar);
        }

        // Delete event (tickets otomatis terhapus via cascade di database)
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus!');
    }

    /**
     * Task 4.5: EventController - Show (Public)
     */
    public function show(Event $event)
    {
        // Detail event dengan relationships
        $event->load(['kategori', 'tikets']);

        // Related events (kategori sama, tanggal > sekarang, maksimal 4 events, kecualikan event ini sendiri)
        $relatedEvents = Event::where('kategori_id', $event->kategori_id)
            ->where('id', '!=', $event->id)
            ->upcoming() // Menggunakan query scope yang kita buat di Model Event sebelumnya
            ->take(4)
            ->get();

        return view('events.show', [
            'event' => $event,
            'relatedEvents' => $relatedEvents
        ]);
    }


    //--------
    // Challenge bulk delete dan clone
    //---------

    public function bulkDestroy(Request $request)
    {
        // 1. Validasi apakah ada ID event yang dipilih
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:events,id'
        ], [
            'ids.required' => 'Pilih minimal satu event yang ingin dihapus!'
        ]);

        $ids = $request->ids;
        $deletedCount = 0;
        $skippedCount = 0;

        // 2. Cek satu per satu untuk keamanan data (menghindari hapus event yang sudah ada penjualan)
        foreach ($ids as $id) {
            $event = Event::find($id);
            
            if ($event && !$event->hasSales()) {
                // Hapus gambar jika bukan gambar default
                if ($event->gambar && $event->gambar !== 'konser.jpg' && \Illuminate\Support\Facades\Storage::disk('public')->exists($event->gambar)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($event->gambar);
                }
                $event->delete();
                $deletedCount++;
            } else {
                $skippedCount++;
            }
        }

        // 3. Beri feedback pesan sukses/peringatan
        if ($deletedCount > 0 && $skippedCount > 0) {
            return redirect()->back()->with('success', "$deletedCount event berhasil dihapus massal. $skippedCount event dilewati karena sudah ada tiket terjual.");
        } elseif ($deletedCount > 0) {
            return redirect()->back()->with('success', "$deletedCount event berhasil dihapus massal!");
        } else {
            return redirect()->back()->with('error', "Gagal menghapus! Semua event yang dipilih sudah memiliki transaksi penjualan tiket.");
        }
    }
    public function clone(Event $event)
    {
        // 1. Duplikat data event utama (tanpa ID dan timestamp baru)
        $newEvent = $event->replicate();
        
        // 2. Modifikasi judul agar user tahu ini hasil kloningan
        $newEvent->judul = $event->judul . ' (Copy)';
        
        // 3. Set tanggal baru ke waktu sekarang agar tidak langsung berstatus 'Completed'
        $newEvent->tanggal_waktu = now()->addDays(7); // default 7 hari ke depan
        $newEvent->save();

        // 4. Duplikat semua tiket yang menempel pada event tersebut
        $event->load('tikets');
        foreach ($event->tikets as $tiket) {
            $newEvent->tikets()->create([
                'tipe' => $tiket->tipe,
                'harga' => $tiket->harga,
                'stok' => $tiket->stok,
            ]);
        }

        return redirect()->route('admin.events.index')->with('success', "Event '{$event->judul}' berhasil diduplikat!");
    }
}