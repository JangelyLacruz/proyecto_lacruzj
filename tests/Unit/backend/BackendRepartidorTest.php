<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendRepartidoresTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'repartidores';

    public function testGetVistaRepartidoresAutorizado(): void
    {
        $res = self::$client->get('repartidores');
        $this->assertEquals(200, $res->getStatusCode());
    }

    public function testListarRepartidores(): void
    {
        $json = $this->postAjax('repartidores', ['accion' => 'listar']);
        $this->assertIsArray($json);
    }
}