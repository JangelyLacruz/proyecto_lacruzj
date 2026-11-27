<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

final class pruebasInterfazModulosCest {
  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/modulos');
  }
  public function verificarElementosModulos(AcceptanceTester $I): void {
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_modulo"]', 'Modulo Interfaz C.A.');
    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
