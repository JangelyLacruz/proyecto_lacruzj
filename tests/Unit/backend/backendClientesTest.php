<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendClientesTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'clientes';
    private string $rifPrueba = 'V99112233';

    public function testGetVistaClientesAutorizado(): void
    {
        $res = self::$client->get('clientes');
        $html = (string) $res->getBody();

        $this->assertEquals(200, $res->getStatusCode());
        $this->assertStringContainsString('TOKEN_CSRF', $html);
        $this->assertStringNotContainsString('Fatal error', $html);
    }

    public function testFlujoCrudClientes(): void
    {

        $reg = $this->postAjax('clientes', [
            'accion' => 'registrar',
            'rif_cedula_cliente' => $this->rifPrueba,
            'razon_social_cliente' => 'Cliente Backend Guzzle',
            'telefono_cliente' => '04129911223',
            'correo_cliente' => 'guzzle@ejemplo.com',
            'direccion_cliente' => 'Av. Guzzle',
        ]);
        $this->assertEquals('success', $reg['icono'] ?? null);

        // 2. Consultar
        $uno = $this->postAjax('clientes', [
            'accion' => 'seleccionarUno',
            'rif_cedula_cliente' => $this->rifPrueba,
        ]);
        $this->assertEquals($this->rifPrueba, $uno['rif_cedula_cliente'] ?? null);

        // 3. Eliminar
        $del = $this->postAjax('clientes', [
            'accion' => 'eliminar',
            'rif_cedula_cliente' => $this->rifPrueba,
        ]);
        $this->assertEquals('success', $del['icono'] ?? null);
    }
}