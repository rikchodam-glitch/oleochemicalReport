<?php

namespace App\Support;

/**
 * Daftar departemen tetap untuk peminjaman Non-Teknisi.
 */
class DepartemenNonTeknisi
{
    /** @var array<int,string> */
    public const DAFTAR = [
        'Produksi CES',
        'QC CES',
        'Produksi EPE',
        'QC EPE',
        'Logistik EPE',
        'Office EPE',
        'Produksi NPA',
        'QC NPA',
        'Logistik NPA',
    ];
}
