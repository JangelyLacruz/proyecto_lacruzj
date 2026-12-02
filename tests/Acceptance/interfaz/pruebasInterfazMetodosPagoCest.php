<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazMetodosPagoCest {
  public function verificarElementosYModalesMetodosPago(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/metodos-pago');

    $I->verificoElementosEnElDOM([
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="nombre_metodo_pago"]',
      '.modalRegistrar input[name="necesita_moneda"]',
      '.modalRegistrar input[name="necesita_banco_emisor"]',
      '.modalRegistrar input[name="necesita_banco_receptor"]',
      '.modalRegistrar input[name="necesita_referencia"]',
      '.modalRegistrar input[name="mostrar_ecommerce"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]',
      '.modalActualizar',
      '.modalActualizar input[name="id_metodo_pago"]',
      '.modalActualizar input[name="nombre_metodo_pago"]',
      '.modalActualizar input[name="necesita_moneda"]',
      '.modalActualizar input[name="necesita_banco_emisor"]',
      '.modalActualizar input[name="necesita_banco_receptor"]',
      '.modalActualizar input[name="necesita_referencia"]',
      '.modalActualizar input[name="mostrar_ecommerce"]',
      '.modalActualizar button[type="submit"]',
      '.modalActualizar button[data-bs-dismiss="modal"]',
    ]);

    // Probar llenado y switches de requerimientos en el modal de registro
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_metodo_pago"]', 'METODO INTERFAZ QA');

    $switches = [
      'necesita_moneda',
      'necesita_banco_emisor',
      'necesita_banco_receptor',
      'necesita_referencia',
      'mostrar_ecommerce',
    ];
    foreach ($switches as $switchName) {
      $selector = ".modalRegistrar input[name=\"{$switchName}\"]";
      $I->marcoODesmarcoElCheckbox($selector, true);
      $I->marcoODesmarcoElCheckbox($selector, false);
    }

    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');

    // Probar modal de edición
    $hayEditar = (bool) $I->executeJS("return document.querySelector('.tabla-ajax tbody tr .botonEditar') !== null;");
    if ($hayEditar) {
      $I->abroElModal('.tabla-ajax tbody tr .botonEditar', '.modalActualizar');
      $nombreCargado = (string) $I->grabValueFrom('.modalActualizar input[name="nombre_metodo_pago"]');
      $I->assertNotSame('', trim($nombreCargado), 'El modal de edición debe cargar el nombre del método de pago.');
      $I->cierroElModal('.modalActualizar button[data-bs-dismiss="modal"]', '.modalActualizar');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
