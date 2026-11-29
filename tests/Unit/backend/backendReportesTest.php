<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendReportesTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'reportes';

    public function testGetVistaReportesAutorizado(): void
    {
        $res = self::$client->get('reportes');
        $this->assertEquals(200, $res->getStatusCode());
    }

    public function testValidacionFechasReporteVentas(): void
    {
        
        $json = $this->postAjax('reportes', [
            'accion' => 'generarReporteVentas',
            'fecha_desde' => '2026-11-20',
            'fecha_hasta' => '2026-11-10', 
        ], 400); 

        $this->assertEquals('error', $json['icono'] ?? null);
    }
}