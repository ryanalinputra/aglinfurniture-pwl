<?php

namespace App\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected $table = 'supplier';

    protected $primaryKey = 'id_supplier';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_supplier',
        'kontak_person',
        'no_hp',
        'alamat',
    ];
}
