<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazExportarBDCest {

  protected function _before(): void {
    $patron = 'C:\xampp\htdocs\proyecto-lacruz-j\tests\_output\*.sql';
    $archivos = glob($patron);
    if ($archivos !== false) {
      foreach ($archivos as $archivo) {
        @unlink($archivo);
      }
    }
  }
  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
  }
  public function verificarElementosExportarBD(AcceptanceTester $I): void {
    $I->waitForElementClickable('#btnExportarBD', 10);
    $I->click('#btnExportarBD');
    $I->waitForElementVisible('#modalExportarBD', 10);

    $I->checkOption('.checkExportBD[value="proyecto_lacruz"]');

    $I->click('#btnConfirmarExportar');

    $I->waitForElementVisible('.swal2-popup', 15);
    $I->see('Exportación iniciada', '.swal2-title');
    $I->click('.swal2-confirm');

    $I->wait(3);

    $patronBusqueda = 'C:\xampp\htdocs\proyecto-lacruz-j\tests\_output\backup_lacruz_*.sql';
    $archivosDescargados = glob($patronBusqueda);

    $I->assertNotEmpty($archivosDescargados, 'El archivo SQL no se descargó en la carpeta _output.');

    $rutaArchivo = end($archivosDescargados);

    $tamano = filesize($rutaArchivo);
    $I->assertGreaterThan(0, $tamano, 'El archivo SQL se descargó pero está vacío.');

    $primerasLineas = file_get_contents($rutaArchivo, false, null, 0, 200);
    $I->assertStringContainsString('Backup: proyecto_lacruz', $primerasLineas, 'El archivo no parece ser un backup SQL válido.');

    $I->comment("¡Base de datos exportada con éxito! Archivo: " . basename($rutaArchivo) . " (" . $tamano . " bytes)");
  }
  public function cierroLaSesion(AcceptanceTester $I): void { {
      $I->cierroSesion();
    }
  }
}
