<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazRutasCest {
  public function verificarElementosYModalesRutas(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/rutas');

    $I->verificoElementosEnElDOM([
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="nombre_ruta"]',
      '.modalRegistrar input[name="precio_ruta"]',
      '.modalRegistrar input[name="minimo_km_ruta"]',
      '.modalRegistrar input[name="maximo_km_ruta"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]',
      '.modalActualizar',
      '.modalActualizar input[name="id_ruta"]',
      '.modalActualizar input[name="nombre_ruta"]',
      '.modalActualizar input[name="precio_ruta"]',
      '.modalActualizar input[name="minimo_km_ruta"]',
      '.modalActualizar input[name="maximo_km_ruta"]',
      '.modalActualizar button[type="submit"]',
      '.modalActualizar button[data-bs-dismiss="modal"]',
    ]);

    // Probar modal registrar y formateo de campos monetarios/km
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_ruta"]', 'RUTA INTERFAZ QA');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_ruta"]', '150');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="minimo_km_ruta"]', '100');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="maximo_km_ruta"]', '500');
    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');

    // Probar apertura y cierre del modal de edición sobre un registro listado
    $hayEditar = (bool) $I->executeJS("return document.querySelector('.tabla-ajax tbody tr .botonEditar') !== null;");
    if ($hayEditar) {
      $I->abroElModal('.tabla-ajax tbody tr .botonEditar', '.modalActualizar');
      $nombreCargado = (string) $I->grabValueFrom('.modalActualizar input[name="nombre_ruta"]');
      $I->assertNotSame('', trim($nombreCargado), 'El modal de edición debe cargar el nombre de la ruta.');
      $I->cierroElModal('.modalActualizar button[data-bs-dismiss="modal"]', '.modalActualizar');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
