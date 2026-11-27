<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazAccesosCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
  }
  public function verificarElementosAccesos(AcceptanceTester $I): void {
    $I->seleccionoLaOpcionDelSidebar('accesos');
    $I->esperoQueCargueElJS();
    $elementosBase = [
      '.selectRolesPermisos',
      '.opcionesRoles',
      '.contenedorPanel',
      '.containerPermEspe',
      '.btnExpandirContraerPermisos',
      '.inputBusquedaPermisos',
      '.paginadorPermisos'
    ];
    foreach ($elementosBase as $selector) {
      $I->waitForElement($selector);
    }
  }
  public function verificarInteraccionAcordeonYSwitches(AcceptanceTester $I): void {

    $I->cliqueoElCampo('.btnExpandirContraerPermisos');
    $selector='.accordion-collapse.show .permiso_checkbox';
    $primerValor= $I->obtengoLaPropiedadOAtributo($selector,'checked');
    $I->comment('Primer valor: '.$primerValor);
    $I->cliqueoElCampo($selector);
    $valorPosterior= $I->obtengoLaPropiedadOAtributo($selector,'checked');
    $I->comment('Segundo valor: '.$valorPosterior);
    $I->cliqueoElCampo($selector);

    $I->assertNotEquals($primerValor,$valorPosterior,'La funcionalidad del swich no está funcionando');

  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
