<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazNotificacionesCest {

  public function verificarElementosCampanaNotificacionesHeader(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->meRedireccionoA('/home');

    $I->verificoElementosEnElDOM([
      '#notificacionesBtn',
      '#notificacionesBtn i',
      '#notificacionesBtn .nroNotNoLeidas',
      '.dropdown-notificaciones',
      '.dropdown-notificaciones .btnMTLNCL',
      '.dropdown-notificaciones .btnETLN',
      '.dropdown-notificaciones .contenedorNotificaciones',
    ]);

    // Desplegar el buzón de notificaciones desde la campanita del header
    $I->veoElElemento('#notificacionesBtn');
    $I->cliqueoElCampo('#notificacionesBtn');
    $I->veoElElemento('.dropdown-notificaciones.show');
    $I->veoElTexto('Notificaciones', '.dropdown-notificaciones');

    // Confirmar que el contenedor renderiza notificaciones o el estado vacío
    $contenidoValido = (bool) $I->executeJS("
      const cont = document.querySelector('.dropdown-notificaciones .contenedorNotificaciones');
      if (!cont) return false;
      const tieneItems = cont.querySelectorAll('li, .notification-item, strong').length > 0;
      const tieneVacio = cont.innerText.toUpperCase().includes('SIN NOTIFICACIONES');
      return tieneItems || tieneVacio;
    ");
    $I->assertTrue($contenidoValido, 'El contenedor de notificaciones debe mostrar items o el mensaje de buzón vacío.');

    // Cerrar nuevamente el dropdown
    $I->cliqueoElCampo('#notificacionesBtn');
    $I->waitForElementNotVisible('.dropdown-notificaciones.show', 10);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
