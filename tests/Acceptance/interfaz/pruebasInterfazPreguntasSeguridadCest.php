<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazPreguntasSeguridadCest {
  public function verificarElementosYModalesPreguntasSeguridad(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/preguntas-seguridad');

    $I->verificoElementosEnElDOM([
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="texto_pregunta"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]',
      '.modalActualizar',
      '.modalActualizar input[name="id_pregunta"]',
      '.modalActualizar input[name="texto_pregunta"]',
      '.modalActualizar button[type="submit"]',
      '.modalActualizar button[data-bs-dismiss="modal"]',
    ]);

    // Probar apertura, escritura, validación visual en tiempo real y cierre del modal de registro
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="texto_pregunta"]', 'Pregunta de interfaz de prueba?');
    $I->esperoValidacionCampo('.modalRegistrar input[name="texto_pregunta"]', 'validado');
    $I->assertTrue(
      $I->veoSiTieneLaClaseCss('.modalRegistrar input[name="texto_pregunta"]', 'validado'),
      'El campo texto_pregunta debería marcarse como validado.'
    );
    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');

    // Probar apertura y cierre del modal de edición sobre un registro listado
    $hayEditar = (bool) $I->executeJS("return document.querySelector('.tabla-ajax tbody tr .botonEditar') !== null;");
    if ($hayEditar) {
      $I->abroElModal('.tabla-ajax tbody tr .botonEditar', '.modalActualizar');
      $valorCargado = (string) $I->grabValueFrom('.modalActualizar input[name="texto_pregunta"]');
      $I->assertNotSame('', trim($valorCargado), 'El modal de edición debe precargar el enunciado de la pregunta.');
      $I->cierroElModal('.modalActualizar button[data-bs-dismiss="modal"]', '.modalActualizar');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
