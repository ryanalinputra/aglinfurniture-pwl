<?php

namespace App\Exceptions;

use DomainException;

/**
 * Faktur berstatus Dibatalkan bersifat final (FR-RET-03): tidak dapat
 * dilunasi, diubah status barangnya, maupun dibatalkan kembali.
 */
class TransaksiSudahDibatalkanException extends DomainException
{
    public static function untukNomorFaktur(?string $noFaktur = null): self
    {
        $faktur = $noFaktur !== null && trim($noFaktur) !== ''
            ? " '{$noFaktur}'"
            : '';

        return new self(
            "Faktur{$faktur} sudah dibatalkan dan bersifat final. "
            .'Tidak ada perubahan yang dapat dilakukan lagi.'
        );
    }
}
