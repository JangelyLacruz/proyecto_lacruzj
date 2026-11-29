<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

require_once __DIR__ . '/BaseBackendTest.php';

final class BackendAccesosTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'accesos';

    public function testGetVistaAccesosAutorizado(): void
    {
        $res = self::$client->get('accesos');
        $this->assertEquals(200, $res->getStatusCode());
    }

    public function testListarPermisos(): void
    {
        $json = $this->postAjax('accesos', ['accion' => 'listar']);
        $this->assertIsArray($json);
    }
}