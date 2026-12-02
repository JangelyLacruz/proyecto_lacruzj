<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazEmpresasEnviosCest {
  public function verificarElementosYModalesEmpresasEnvios(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/empresasEnvios');

    $I->verificoElementosEnElDOM([
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="nombre_empresa"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]',
      '.modalActualizar',
      '.modalActualizar input[name="id_empresa_envios"]',
      '.modalActualizar input[name="nombre_empresa"]',
      '.modalActualizar button[type="submit"]',
      '.modalActualizar button[data-bs-dismiss="modal"]',
    ]);

    // Probar modal de registro
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_empresa"]', 'EMPRESA INTERFAZ QA');
    $I->assertTrue(
      $I->veoSiTieneLaClaseCss('.modalRegistrar input[name="nombre_empresa"]', 'validado'),
      'El campo nombre_empresa debe validarse correctamente en tiempo real.'
    );
    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');

    // Probar modal de edición
    $hayEditar = (bool) $I->executeJS("return document.querySelector('.tabla-ajax tbody tr .botonEditar') !== null;");
    if ($hayEditar) {
      $I->abroElModal('.tabla-ajax tbody tr .botonEditar', '.modalActualizar');
      $nombreCargado = (string) $I->grabValueFrom('.modalActualizar input[name="nombre_empresa"]');
      $I->assertNotSame('', trim($nombreCargado), 'El modal de edición debe precargar el nombre de la empresa.');
      $I->cierroElModal('.modalActualizar button[data-bs-dismiss="modal"]', '.modalActualizar');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
