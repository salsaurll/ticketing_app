<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class Event extends Model
{
    use HasFactory;

    // 2.1.1
    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'lokasi',
        'gambar',
        'tanggal_waktu',
    ];

    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    // 2.1.2
    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // 2.1.3
    public function getStatusAttribute()
    {
        $waktuEvent = $this->tanggal_waktu;
        $sekarang = Carbon::now();

        if ($waktuEvent->isFuture()) {
            return "Upcoming";
        }

        if ($sekarang->between($waktuEvent, $waktuEvent->copy()->addHours(3))) {
            return "Ongoing";
        }

        return "Completed";
    }

    // 2.1.4
    public function hasSales()
    {
        return $this->orders()->count() > 0;
    }

    // 2.1.5
    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_waktu', '>', Carbon::now());
    }

    public function scopeOngoing($query)
    {
        return $query->whereBetween('tanggal_waktu', [
            Carbon::now()->subHours(3), 
            Carbon::now()
        ]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('tanggal_waktu', '<', Carbon::now()->subHours(3));
    }

    // 2.1.6
    public function getImageUrlAttribute()
    {
        $gambar = $this->gambar;

        if (filter_var($gambar, FILTER_VALIDATE_URL)) {
            return $gambar;
        }

        if ($gambar && Storage::disk('public')->exists($gambar)) {
            return Storage::url($gambar);
        }

        return asset('images/konser.jpg');
    }
}