<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

final class pruebasAceptacionAccesosCest {

  public function inicioLaSesion(AcceptanceTester $I): void {
    $I->inicioSesion();
  }
  /**
   * UAT-026: Listar permisos del sistema
   */
  public function verificarListarPermisos(AcceptanceTester $I): void {
    $I->esperoQueCargueElJS();
    $I->cliqueoElCampo('a[href="#multiNivelCollapse1"]');
    $I->scroleoHastaElElemento('.liSidebar a[href$="/accesos"]');
    $I->cliqueoElCampo('.liSidebar a[href$="/accesos"]');

    // 1. Verificar que cargan los roles a la izquierda
    $I->veoElElemento('.opcionesRoles', 10);
    $I->veoElElemento('.opcionesRoles a.active', 10);

    // 2. Verificar que carga el acordeón de módulos a la derecha
    $I->veoElElemento('.containerPermEspe .accordion-button', 10);

    // 3. Hacer clic en "Expandir" para que los checkboxes se hagan visibles
    $I->cliqueoElCampo('.btnExpandirContraerPermisos');

    // 4. Ahora sí, verificar que los checkboxes están visibles en la pantalla
    $I->veoElElemento('.permiso_checkbox');
    $I->hagoUnaCapturaDePantalla('accesos/UAT026_Listar_Accesos');
  }
  
  /**
   * UAT-027: Habilitar un permiso (Módulo de BANCOS)
   * @depends verificarListarPermisos
   */
  public function verificarHabilitarPermiso(AcceptanceTester $I): void {
    $I->meRedireccionoA('/accesos');
    $I->veoElElemento('.opcionesRoles', 10);

    $idRol = $I->grabAttributeFrom('.opcionesRoles', 'idRol');
    $I->click(['css' => "li.opcionesRoles[idRol='$idRol'] a"]);
    $I->waitForElementVisible('.containerPermEspe .accordion-button', 10);
    $I->wait(2);

    // Script JS: Busca el acordeón del módulo 'BANCOS' 
    $datosCheckbox = $I->executeJS("
      let acordeones = document.querySelectorAll('.accordion-item');
      for (let item of acordeones) {
          if (item.innerText.toUpperCase().includes('BANCOS')) {
              item.querySelector('.accordion-button').click(); // Abre el acordeón
              let body = item.querySelector('.accordion-body');
              if(!body) continue;
              let b = body.querySelector('.permiso_checkbox');
              if (b) {
                  if (b.checked) b.click(); // Si ya estaba prendido, lo apagamos
                  return [b.getAttribute('idmodulo'), b.getAttribute('idpermiso')];
              }
          }
      }
      return null;
    ");

    if ($datosCheckbox) {
      $I->wait(2); // Esperar que procese el apagado 

      $I->executeJS("
          let acordeones = document.querySelectorAll('.accordion-item');
          for (let item of acordeones) {
              if (item.innerText.toUpperCase().includes('BANCOS')) {
                  let b = item.querySelector('.permiso_checkbox');
                  if (b && !b.checked) b.click();
              }
          }
      ");
      $I->wait(2);

      $idModulo = $datosCheckbox[0];
      $idPermiso = $datosCheckbox[1];

      // Validar que en BD está activo (1)
      $I->seeInDatabase('proyecto_lacruz_seguridad_pruebas.accesos', [
        'id_rol'     => $idRol,
        'id_modulo'  => $idModulo,
        'id_permiso' => $idPermiso,
        'status'     => 1
      ]);
      $I->makeScreenshot('UAT027_Habilitar_Permiso');
    }
  }
  /**
   * UAT-028: Deshabilitar un permiso (Target: Módulo de BANCOS)
   * @depends verificarListarPermisos
   */
  public function verificarDeshabilitarPermiso(AcceptanceTester $I): void {   
    $I->waitForElementVisible('.opcionesRoles', 10);
    $idRol = $I->grabAttributeFrom('.opcionesRoles', 'idRol');
    $I->click(['css' => "li.opcionesRoles[idRol='$idRol'] a"]);
    $I->waitForElementVisible('.containerPermEspe .accordion-button', 10);
    $I->wait(2);

    // Script JS: Busca el acordeón del módulo 'BANCOS' y apaga su primer switch
    $datosCheckbox = $I->executeJS("
        let acordeones = document.querySelectorAll('.accordion-item');
        for (let item of acordeones) {
            if (item.innerText.toUpperCase().includes('BANCOS')) {
                item.querySelector('.accordion-button').click();
                let body = item.querySelector('.accordion-body');
                if(!body) continue;
                let b = body.querySelector('.permiso_checkbox');
                if (b) {
                    if (!b.checked) b.click(); // Si ya estaba apagado, lo encendemos
                    return [b.getAttribute('idmodulo'), b.getAttribute('idpermiso')];
                }
            }
        }
        return null;
    ");

    if ($datosCheckbox) {
      $I->wait(2); // Esperar que procese el encendido 

      $I->executeJS("
                let acordeones = document.querySelectorAll('.accordion-item');
                for (let item of acordeones) {
                    if (item.innerText.toUpperCase().includes('BANCOS')) {
                        let b = item.querySelector('.permiso_checkbox');
                        if (b && b.checked) b.click();
                    }
                }
            ");
      $I->wait(2);

      $idModulo = $datosCheckbox[0];
      $idPermiso = $datosCheckbox[1];

      // Validar que en BD está inactivo (0)
      $I->seeInDatabase('proyecto_lacruz_seguridad_pruebas.accesos', [
        'id_rol'     => $idRol,
        'id_modulo'  => $idModulo,
        'id_permiso' => $idPermiso,
        'status'     => 0
      ]);
      $I->makeScreenshot('UAT028_Deshabilitar_Permiso');
    }
  }
  /**
   * @depends verificarDeshabilitarPermiso
   */
  public function cierroLaSession(AcceptanceTester $I): void{
    $I->cierroSesion();
  }
}
