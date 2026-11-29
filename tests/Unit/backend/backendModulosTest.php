<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendModulosTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'modulos';

    public function testGetVistaModulosAutorizado(): void
    {
        $res = self::$client->get('modulos');
        $this->assertEquals(200, $res->getStatusCode());
    }

    public function testListarModulos(): void
    {
        $json = $this->postAjax('modulos', ['accion' => 'listar']);
        $this->assertIsArray($json);
    }
}