<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokOpname extends Model
{
    protected $table = 'stok_opname';
    protected $fillable = ['nomor', 'tanggal', 'petugas', 'catatan', 'status', 'user_id'];
    protected $casts = ['tanggal' => 'date'];

    public function detail()
    {
        return $this->hasMany(StokOpnameDetail::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }
}
