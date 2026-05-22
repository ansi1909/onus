<?php

namespace App\Service;

class CryptoLedgerService
{
    /**
     * Generates an immutable cryptographic hash based on the event data and the previous hash.
     * Uses the SHA-256 algorithm (industry and Web3 standard).
     */
    public function generarHashActual(
        string $hashAnterior, 
        string $idProducto, 
        string $tipoEvento, 
        float $cantidad
    ): string {
        // Concatenate all critical values into a single strict string.
        // If a single decimal or letter changes, the string will be different.
        $datosConcatenados = sprintf(
            '%s|%s|%s|%.2f', 
            $hashAnterior, 
            $idProducto, 
            $tipoEvento, 
            $cantidad
        );

        // Generate the immutable hash
        return hash('sha256', $datosConcatenados);
    }
}