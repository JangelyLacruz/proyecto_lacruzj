<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazOrdenesServiciosCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/ordenesServicios');
  }
  public function verificarElementosOrdenesServicios(AcceptanceTester $I): void {
    $I->waitForElementVisible('.dt-search input', 15);

    $elementosBase = [
      '.tabla-ajax',
      '.modalDetallesOrden',
      '#tab-info-orden',
      '#tab-cliente-orden',
      '#tab-ubicacion-orden',
      '.modalGestionarOrden',
      '.modalGestionarOrden select.selectNuevoStatus',
      '.modalGestionarOrden input.nueva_fecha_ejecucion'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }
    $I->waitForElementVisible('.btnVerOrdenServicio', 15);
    $I->click('.btnVerOrdenServicio');
    $I->waitForElementVisible('.modalDetallesOrden', 10);
    $I->executeJS("bootstrap.Tab.getOrCreateInstance(document.querySelector('#tab-cliente-orden')).show();");
    $I->waitForElementVisible('.modalDetallesOrden .rif_cedula_cliente', 5);

    $I->executeJS("bootstrap.Tab.getOrCreateInstance(document.querySelector('#tab-ubicacion-orden')).show();");
    $I->waitForElementVisible('.modalDetallesOrden .url_direccion_btn', 5);

    $I->click('.modalDetallesOrden .btn-close');
    $I->waitForElementNotVisible('.modalDetallesOrden', 10);

    $hayBotonGestion = (bool) $I->executeJS("return document.querySelectorAll('.btnGestionarOrden').length > 0;");

    if ($hayBotonGestion) {
      $I->click('.btnGestionarOrden');
      $I->waitForElementVisible('.modalGestionarOrden', 10);

      $I->executeJS("
        let sel = document.querySelector('.modalGestionarOrden select.selectNuevoStatus');
        sel.value = '1';
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      ");
      $I->waitForElementVisible('.modalGestionarOrden .nueva_fecha_ejecucion', 5);

      $fechaPrueba = date('Y-m-d');
      $I->fillField('.modalGestionarOrden .nueva_fecha_ejecucion', $fechaPrueba);
      $I->seeInField('.modalGestionarOrden .nueva_fecha_ejecucion', $fechaPrueba);

      $I->click('.modalGestionarOrden button[data-bs-dismiss="modal"]');
      $I->waitForElementNotVisible('.modalGestionarOrden', 10);
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
