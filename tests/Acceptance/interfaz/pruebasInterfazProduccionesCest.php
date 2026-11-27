<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazProduccionesCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/producciones');
  }
  public function verificarElementosProducciones(AcceptanceTester $I): void {
    
    $elementosBase = [
      'button[data-bs-target=".modalRegistrar"]',
      '#btnAgregarProducto',
      '#templateProductoFila',
      '.modalRegistrar',
      '.modalActualizar',
      '.modalConsultar',
      '#tbodyProductosConsulta'
    ];

    foreach ($elementosBase as $selector) {
      $I->seeElementInDOM($selector);
    }

    $I->click('button[data-bs-target=".modalRegistrar"]');
    $I->waitForElementVisible('.modalRegistrar', 10);

    $I->executeJS("
      if (document.querySelectorAll('#contenedorProductos .fila-producto').length === 0) {
        document.querySelector('#btnAgregarProducto').click();
      }
    ");
    $I->waitForElementVisible('.modalRegistrar .fila-producto', 10);

    $I->click('#btnAgregarProducto');
    $I->waitForJS("return document.querySelectorAll('#contenedorProductos .fila-producto').length >= 2;", 10);
    $I->click('#contenedorProductos .fila-producto:last-child .btn-eliminar-fila');
    $I->wait(1);

    $I->waitForJS("return document.querySelectorAll('.modalRegistrar .fila-producto .selectProductos option').length > 1;", 15);
    $I->fillField('.modalRegistrar .fila-producto input.cantidad-producto', '25');
    $I->seeInField('.modalRegistrar .fila-producto input.cantidad-producto', '25');

    $I->click('.modalRegistrar button[data-bs-dismiss="modal"]');
    $I->waitForElementNotVisible('.modalRegistrar', 10);
    $I->waitForElementVisible('.dt-search input', 10);

    $I->executeJS("
        let btnConsulta = document.querySelector('.botonConsultar');
        if(btnConsulta) btnConsulta.click();
    ");

    $I->waitForElementVisible('.modalConsultar', 10);
    $I->seeElementInDOM('#tbodyProductosConsulta');
    $I->click('.modalConsultar .btn-close');
    $I->waitForElementNotVisible('.modalConsultar', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
