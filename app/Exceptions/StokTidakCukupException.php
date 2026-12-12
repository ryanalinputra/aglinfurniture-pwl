<?php

namespace App\Exceptions;

use DomainException;

class StokTidakCukupException extends DomainException
{
    /**
     * @param  list<string>  $namaPaket
     */
    public function __construct(
        public readonly int $idBarang,
        public readonly string $namaBarang,
        public readonly int $stokTersedia,
        public readonly int $kebutuhan,
        public readonly array $namaPaket = [],
    ) {
        $detailPaket = $this->namaPaket !== []
            ? ' (terkait paket: '.implode(', ', $this->namaPaket).')'
            : '';

        $pesan = "Stok '{$this->namaBarang}' tidak mencukupi{$detailPaket}: tersedia {$this->stokTersedia}, dibutuhkan {$this->kebutuhan}.";

        parent::__construct($pesan);
    }
}
