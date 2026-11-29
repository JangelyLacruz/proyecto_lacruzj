<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendProveedoresTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'proveedores';

    public function testGetVistaProveedoresAutorizado(): void
    {
        $res = self::$client->get('proveedores');
        $html = (string) $res->getBody();

        $this->assertEquals(200, $res->getStatusCode());
        $this->assertStringContainsString('TOKEN_CSRF', $html);
    }

    public function testListarProveedores(): void
    {
        $json = $this->postAjax('proveedores', ['accion' => 'listar']);
        $this->assertIsArray($json); 
    }
}