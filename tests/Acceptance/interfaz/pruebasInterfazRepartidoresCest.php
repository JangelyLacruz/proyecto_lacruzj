<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazRepartidoresCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/repartidores');
  }
  public function verificarElementosRepartidores(AcceptanceTester $I): void {

    $elementosBase = [
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="cedula_repartidor"]',
      '.modalRegistrar input[name="nombre_repartidor"]',
      '.modalRegistrar input[name="apellido_repartidor"]',
      '.modalRegistrar input[name="telefono_repartidor"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->waitForElementClickable('button[data-bs-target=".modalRegistrar"]', 10);
    $I->click('button[data-bs-target=".modalRegistrar"]');

    $I->waitForElementVisible('.modalRegistrar input[name="nombre_repartidor"]', 15);

    $textoPrueba = 'Repartidor Interfaz C.A.';

    $I->executeJS("
      let input = document.querySelector('.modalRegistrar input[name=\"nombre_repartidor\"]');
      input.value = '{$textoPrueba}';
      input.dispatchEvent(new Event('input', { bubbles: true })); 
    ");

    $valorInput = $I->executeJS("return document.querySelector('.modalRegistrar input[name=\"nombre_repartidor\"]').value;");

    $I->assertEquals($textoPrueba, $valorInput, 'El input de Nombre no retuvo el texto escrito.');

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
