<?php

declare(strict_types=1);

namespace Tests\Acceptance\humo;

use Tests\Support\AcceptanceTester;

/**
 * Prueba de humo para verificar la carga física y HTTP (2xx) de los recursos vitales del módulo de usuarios.
 *
 * @group anderson
 */
final class pruebasDeHumoRecursosUsuariosCest
{
  public function verificarRecursosDeLoginUsuarios(AcceptanceTester $I): void
  {
    $I->meRedireccionoA('/');
    $I->resetCookie('JLACRUZ');
    $I->activoModoPruebasConCookieTemp();
    $I->meRedireccionoA('/usuarios/login');

    $recursosLogin = [
      'src/assets/css/plugins/bootstrap.min.css',
      'src/assets/css/plugins/sweetalert2.min.css',
      'src/assets/css/header.css',
      'src/assets/js/plugins/jquery-3.7.1.min.js',
      'src/assets/js/plugins/bootstrap.min.js',
      'src/assets/js/plugins/sweetalert2.all.min.js',
      'src/assets/js/modulos/global.js',
      'src/vistas/usuarios/login.php',
      'src/assets/css/login.css',
      'src/assets/js/modulos/usuarios.js',
    ];

    foreach ($recursosLogin as $rutaRecurso) {
      $I->verificoLaCargaDelRecurso($rutaRecurso);
    }
  }

  public function verificarRecursosDelModuloUsuarios(AcceptanceTester $I): void
  {
    $I->inicioSesion();
    $I->seleccionoLaOpcionDelSidebar('/usuarios');
    $I->seeInCurrentUrl('/usuarios');

    $recursosModulo = [
      'src/assets/css/plugins/bootstrap.min.css',
      'src/assets/css/plugins/dataTables.bootstrap5.min.css',
      'src/assets/css/plugins/sweetalert2.min.css',
      'src/assets/css/header.css',
      'src/assets/js/plugins/jquery-3.7.1.min.js',
      'src/assets/js/plugins/dataTables.min.js',
      'src/assets/js/plugins/sweetalert2.all.min.js',
      'src/assets/js/modulos/global.js',
      'src/vistas/usuarios/usuarios.php',
      'src/assets/js/modulos/usuarios.js',
    ];

    foreach ($recursosModulo as $rutaRecurso) {
      $I->verificoLaCargaDelRecurso($rutaRecurso);
    }
  }

  public function _afterClass(AcceptanceTester $I): void
  {
    $I->resetCookie('TEMP');
  }
}
