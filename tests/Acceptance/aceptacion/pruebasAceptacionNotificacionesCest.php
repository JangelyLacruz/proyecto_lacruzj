<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasAceptacionNotificacionesCest {

  private function asegurarNotificacionesDePrueba(AcceptanceTester $I, int $cantidadMinima = 1): void {
    $filas = $I->ejecutoSqlEnBaseDeDatosDePruebas(
      "SELECT COUNT(*) AS total 
        FROM notificaciones 
        WHERE cedula_usuario = :cedula AND
        titulo_notificacion LIKE :titulo AND
        texto_notificacion LIKE :texto AND 
        status = 1
      ",
      [
        ':cedula' => 'V30485684',
        ':titulo' => 'Prueba QA%',
        ':texto' => 'Notificación generada para prueba automatizada%'
      ],
      'seguridad'
    );
    $total = (int) ($filas[0]['total'] ?? 0);
    if ($total < $cantidadMinima) {
      for ($i = $total; $i < $cantidadMinima; $i++) {
        $ultimoId = $I->insertoEnBaseDeDatosDePruebas('notificaciones', [
          'cedula_usuario' => 'V30485684',
          'id_icono_notificacion' => 1,
          'id_tipo_notificacion' => 2,
          'tiempo_notificacion' => 0,
          'titulo_notificacion' => 'Prueba QA ' . ($i + 1),
          'texto_notificacion' => 'Notificación generada para prueba automatizada ' . bin2hex(random_bytes(2)),
          'fecha_creacion_notificacion' => date('Y-m-d H:i:s'),
          'status' => 1,
        ], 'seguridad');
        if ($ultimoId == '') {
          $I->fail('El registro no pudo ser efectuado en la base de datos.');
        }
      }
      $I->reloadPage();
    }
  }
  public function verificarListarNotificacionesEnCampana(AcceptanceTester $I): void {
    $I->inicioSesion();
    $this->asegurarNotificacionesDePrueba($I);
    $I->meRedireccionoA('/home');

    $I->veoElElemento('#notificacionesBtn .nroNotNoLeidas');
    $I->cliqueoElCampo('#notificacionesBtn');
    $I->veoElElemento('.dropdown-notificaciones.show');
    $I->veoElTexto('Prueba QA', '.dropdown-notificaciones .contenedorNotificaciones');
    $I->veoElElemento('.dropdown-notificaciones .btnMTLNCL');
    $I->veoElElemento('.dropdown-notificaciones .btnETLN');
    $I->cliqueoElCampo('#notificacionesBtn');
  }
  public function verificarMarcarTodasNotificacionesComoLeidas(AcceptanceTester $I): void {
    $I->inicioSesion();
    $this->asegurarNotificacionesDePrueba($I, 1);

    $I->cliqueoElCampo('#notificacionesBtn');
    $I->cliqueoElCampo('.dropdown-notificaciones .btnMTLNCL');
    $I->confirmoLaAlertaSweetAlert();
    $I->esperoQueCargueElJS();

    $I->noVeoEnBaseDeDatosDePruebas('notificaciones', [
      'cedula_usuario' => 'V30485684',
      'status' => 1,
    ], 'seguridad');
    $I->veoEnBaseDeDatosDePruebas('notificaciones', [
      'cedula_usuario' => 'V30485684',
      'status' => 2,
    ], 'seguridad');
  }
  public function verificarVaciarBuzonDeNotificaciones(AcceptanceTester $I): void {
    $I->inicioSesion();
    $this->asegurarNotificacionesDePrueba($I, 1);
    $I->meRedireccionoA('/home');

    $I->cliqueoElCampo('#notificacionesBtn');
    $I->veoElElemento('.dropdown-notificaciones.show .btnETLN');
    $I->cliqueoElCampo('.dropdown-notificaciones .btnETLN');
    $I->confirmoLaAlertaSweetAlert(10, false);
    $I->esperoLaAlertaSweetAlert('Notificaciones eliminadas', null, 15);
    $I->esperoQueCargueElJS();
    $I->cliqueoElCampo('#notificacionesBtn');

    $I->veoElTexto('SIN NOTIFICACIONES', '.dropdown-notificaciones .contenedorNotificaciones');
    $I->noVeoEnBaseDeDatosDePruebas('notificaciones', [
      'cedula_usuario' => 'V30485684',
      'status' => 1,
    ], 'seguridad');
    $I->noVeoEnBaseDeDatosDePruebas('notificaciones', [
      'cedula_usuario' => 'V30485684',
      'status' => 2,
    ], 'seguridad');
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
