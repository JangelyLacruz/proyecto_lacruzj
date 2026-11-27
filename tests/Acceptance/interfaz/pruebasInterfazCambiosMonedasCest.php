<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazCambiosMonedasCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/monedas/cambios-monedas');
  }
  public function verificarElementosCambiosMonedas(AcceptanceTester $I): void {

    $elementosBase = [
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar select.selectMonedas',
      '.modalRegistrar input[name="valor_moneda"]',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->click('button[data-bs-target=".modalRegistrar"]');
    $I->waitForElementVisible('.modalRegistrar', 10);
    $I->waitForJS("return document.querySelectorAll('.selectMonedas option').length > 1;", 15);
    $opcionMoneda = $I->executeJS("return document.querySelector('.selectMonedas option:not([value=\"\"])').value;");
    $I->selectOption('.selectMonedas', ['value' => $opcionMoneda]);
    $I->fillField('.modalRegistrar input[name="valor_moneda"]', '60.50');
    $I->seeInField('.modalRegistrar input[name="valor_moneda"]', '60,50');

    $I->click('.modalRegistrar button[data-bs-dismiss="modal"]');
    $I->waitForElementNotVisible('.modalRegistrar', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
