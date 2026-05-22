<?php

namespace App\Tests\Service;

use App\Service\CryptoLedgerService;
use PHPUnit\Framework\TestCase;

class CryptoLedgerServiceTest extends TestCase
{
    public function testGeneracionDeHashEsConsistenteYSegura(): void
    {
        // 1. Preparamos los datos de prueba
        $servicio = new CryptoLedgerService();
        $idProducto = 'uuid-producto-123';
        $cantidad = 50.00;
        $hashAnterior = 'hash_anterior_totalmente_seguro_123';
        $tipoEvento = 'IN_STOCK';

        // 2. Generamos dos hashes con los mismos datos exactos
        $hash1 = $servicio->generarHashActual($hashAnterior, $idProducto, $tipoEvento, $cantidad);
        $hash2 = $servicio->generarHashActual($hashAnterior, $idProducto, $tipoEvento, $cantidad);

        // Prueba A: Los hashes deben ser idénticos si los datos no cambian
        $this->assertEquals($hash1, $hash2);

        // 3. Alteramos un poco los datos (ej. un céntimo más)
        $hashAlterado = $servicio->generarHashActual($hashAnterior, $idProducto, $tipoEvento, 50.01);

        // Prueba B: Si cambiamos un detalle mínimo, el hash debe cambiar por completo
        $this->assertNotEquals($hash1, $hashAlterado);
    }
}