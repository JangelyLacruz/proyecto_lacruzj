<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazReportesCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/reportes');
  }
  public function verificarElementosReportes(AcceptanceTester $I): void {
    $I->waitForElementVisible('#mainContent', 10);
    $I->seeElementInDOM('input.nombreVista[value="reportes"]');

    $I->seeElement('#formReporteVentas');
    $I->seeElement('#formReporteCompras');
    $I->seeElement('#formCierreCaja');
    $I->seeElement('#formReporteServicios');
    $I->seeElement('#formReporteProductos');
    $I->seeElement('#formReporteMateriaPrima');

    $I->click('#formReporteVentas button[type="submit"]');
    $I->waitForElementVisible('.swal2-popup', 10);
    $I->see('Debe seleccionar el intervalo de fechas (Desde y Hasta)', '.swal2-html-container');
    $I->click('.swal2-confirm');
    $I->waitForElementNotVisible('.swal2-container', 10);

    $I->click('#formCierreCaja button[type="submit"]');
    $I->waitForElementVisible('.swal2-popup', 10);
    $I->see('Debe seleccionar una fecha de cierre', '.swal2-html-container');
    $I->click('.swal2-confirm');
    $I->waitForElementNotVisible('.swal2-container', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
