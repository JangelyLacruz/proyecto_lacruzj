<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazClientesCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/clientes');
  }
  public function verificarElementosClientes(AcceptanceTester $I): void {

    $elementosBase = [
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar select[name="codigo_rif_cedula_cliente"]',
      '.modalRegistrar input[name="rif_cedula_cliente"]',
      '.modalRegistrar input[name="razon_social_cliente"]',
      '.modalRegistrar select[name="prefijo_telefono_cliente"]',
      '.modalRegistrar input[name="telefono_cliente"]',
      '.modalRegistrar input[name="correo_cliente"]',
      '.modalRegistrar textarea[name="direccion_cliente"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->click('button[data-bs-target=".modalRegistrar"]');
    $I->waitForElementVisible('.modalRegistrar', 10);

    $textoPrueba = 'Cliente Interfaz C.A.';

    $I->executeJS("
        let input = document.querySelector('.modalRegistrar input[name=\"razon_social_cliente\"]');
        input.value = '{$textoPrueba}';
        input.dispatchEvent(new Event('input', { bubbles: true })); // Avisamos al JS del sistema
        ");

    $I->fillField('.modalRegistrar input[name="razon_social_cliente"]', 'Cliente Interfaz C.A.');

    $valorInput = $I->executeJS("return document.querySelector('.modalRegistrar input[name=\"razon_social_cliente\"]').value;");

    $I->assertEquals($textoPrueba, $valorInput, 'El input de Razón Social no retuvo el texto escrito.');

    $I->click('.modalRegistrar button[data-bs-dismiss="modal"]');
    $I->waitForElementNotVisible('.modalRegistrar', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I) {
    $I->cierroSesion();
  }
}
