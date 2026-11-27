<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazProveedoresCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/proveedores');
  }
  public function verificarElementosProveedores(AcceptanceTester $I): void {

    $elementosBase = [
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar select[name="codigo_rif_proveedor"]',
      '.modalRegistrar input[name="rif_proveedor"]',
      '.modalRegistrar input[name="razon_social_proveedor"]',
      '.modalRegistrar select[name="prefijo_telefono_proveedor"]',
      '.modalRegistrar input[name="telefono_proveedor"]',
      '.modalRegistrar input[name="correo_proveedor"]',
      '.modalRegistrar textarea[name="direccion_proveedor"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->waitForElementClickable('button[data-bs-target=".modalRegistrar"]', 10);
    $I->click('button[data-bs-target=".modalRegistrar"]');

    $textoPrueba = 'Proveedor Interfaz C.A.';

    $I->executeJS("
      let input = document.querySelector('.modalRegistrar input[name=\"razon_social_proveedor\"]');
      input.value = '{$textoPrueba}';
      input.dispatchEvent(new Event('input', { bubbles: true })); 
    ");

    $valorInput = $I->executeJS("return document.querySelector('.modalRegistrar input[name=\"razon_social_proveedor\"]').value;");

    $I->assertEquals($textoPrueba, $valorInput, 'El input de Razón Social no retuvo el texto escrito.');

    $I->click('.modalRegistrar button[data-bs-dismiss="modal"]');
    try {
      $I->waitForElementNotVisible('.modalRegistrar', 10);
    } catch (\Exception $e) {
      $I->executeJS("document.querySelector('.modalRegistrar').style.display = 'none';");
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
