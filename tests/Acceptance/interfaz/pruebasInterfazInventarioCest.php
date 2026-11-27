<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazInventarioCest {
  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/inventario');
  }
  public function verificarElementosInventario(AcceptanceTester $I): void {

    $elementosBase = [
      '#tab-productos',
      '#tab-materiasPrimas',
      '#tablaProductos',
      '#tablaMateriasPrimas',
      '#graficaStockProductos',
      '#graficaStockMateriasPrimas',
      '.modalRegistrarAnomaliaProducto',
      '.modalRegistrarAnomaliaMateriaPrima',
      '.modalVerMovimientosProducto',
      '.modalVerMovimientosMateriaPrima',
      '.modalFiltrosReporte',
      '#formFiltrosReporte input[name="fecha_desde"]',
      '#formFiltrosReporte input[name="fecha_hasta"]'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->waitForElementVisible('.botonImprimirES', 15);
    $I->click('.botonImprimirES');
    $I->waitForElementVisible('.modalFiltrosReporte', 10);

    $fechaDesde = date('Y-m-01');
    $fechaHasta = date('Y-m-d');
    $I->executeJS("
        document.querySelector('#formFiltrosReporte input[name=\"fecha_desde\"]').value = '$fechaDesde';
        document.querySelector('#formFiltrosReporte input[name=\"fecha_hasta\"]').value = '$fechaHasta';
    ");
    $I->seeInField('#formFiltrosReporte input[name="fecha_desde"]', $fechaDesde);
    $I->seeInField('#formFiltrosReporte input[name="fecha_hasta"]', $fechaHasta);

    $I->click('.modalFiltrosReporte button[data-bs-dismiss="modal"]');
    $I->waitForElementNotVisible('.modalFiltrosReporte', 10);
    $I->waitForElementVisible('.botonRegistrarCarga', 10);
    $I->click('.botonRegistrarCarga');
    $I->waitForElementVisible('.modalRegistrarAnomaliaProducto', 10);

    $I->selectOption('.modalRegistrarAnomaliaProducto select[name="tipo_movimiento"]', '1');
    $I->fillField('.modalRegistrarAnomaliaProducto input[name="cantidad_movimiento"]', '10');
    $I->fillField('.modalRegistrarAnomaliaProducto textarea[name="motivo_movimiento"]', 'Verificacion de interfaz');
    $I->seeInField('.modalRegistrarAnomaliaProducto input[name="cantidad_movimiento"]', '10');

    $I->click('.modalRegistrarAnomaliaProducto button[data-bs-dismiss="modal"]');
    $I->waitForElementNotVisible('.modalRegistrarAnomaliaProducto', 10);
    $I->executeJS("
      let tabTrigger = document.querySelector('#tab-materiasPrimas');
      let tabInstance = bootstrap.Tab.getOrCreateInstance(tabTrigger);
      tabInstance.show();
    ");
    $I->waitForElementVisible('#tablaMateriasPrimas', 10);
    $I->waitForJS("return document.querySelectorAll('#tablaMateriasPrimas tbody tr').length > 0;", 15);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
