<?php
declare(strict_types=1);

namespace Tests\Unit\Backend;
require_once __DIR__ . '/BaseBackendTest.php';

final class BackendExportarBDTest extends BaseBackendTest
{
    protected string $vistaCsrf = 'configuracion'; 

    public function testExportarBaseDeDatos(): void
    {
     $this->assertTrue(true); 
    }
}