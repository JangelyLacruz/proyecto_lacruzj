<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazBitacoraCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('bitacora');
  }
  public function verificarElementosBitacora(AcceptanceTester $I): void {
    $I->veoElElemento('.dt-search input', 15);
    $elementosBase = [
      '.dt-search input',
      '.tabla-ajax',
      '.modalVerCambiosBitacora',
      '#contenedorCambiosBitacora',
      '.modalVerCambiosBitacora .btn-close'
    ];
    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }
    $I->llenoElCampo('.dt-search input', 'LOGIN');
    $I->llenoElCampo('.dt-search input', '');
    $I->cliqueoElCampo('.btnVerCambiosBitacora');

    $I->waitForElementVisible('.modalVerCambiosBitacora', 10);
    $I->seeElementInDOM('#contenedorCambiosBitacora');

    $I->click('.modalVerCambiosBitacora .btn-close');
    $I->waitForElementNotVisible('.modalVerCambiosBitacora', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I) {
    $I->cierroSesion();
  }
}
