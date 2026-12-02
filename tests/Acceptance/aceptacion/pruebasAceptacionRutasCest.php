<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 * 
 */
final class pruebasAceptacionRutasCest {
  private string $rutaCreada = '';
  private string $rutaEditada = '';

  public function verificarListarRutas(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/rutas');
    $I->veoElElemento('.tabla-ajax tbody tr');
  }
  public function verificarRegistrarRuta(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/rutas');
    $this->rutaCreada = 'RUTA QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_ruta"]', $this->rutaCreada);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_ruta"]', '250');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="minimo_km_ruta"]', '1000');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="maximo_km_ruta"]', '5000');
    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Ruta registrada');

    $I->buscoEnDataTable($this->rutaCreada);
    $I->veoEnBaseDeDatosDePruebas('rutas', [
      'nombre_ruta' => $this->rutaCreada,
      'precio_ruta' => '2.50',
      'minimo_km_ruta' => '10.00',
      'maximo_km_ruta' => '50.00',
      'status' => 1,
    ]);
  }
  public function verificarEditarRuta(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/rutas');

    if ($this->rutaCreada === '') {
      $this->rutaCreada = 'RUTA EDIT QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_ruta"]', $this->rutaCreada);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_ruta"]', '250');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="minimo_km_ruta"]', '1000');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="maximo_km_ruta"]', '5000');
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Ruta registrada');
    }

    $this->rutaEditada = 'RUTA ACT QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModalDeEditarDelRegistro($this->rutaCreada);
    $idRuta = (string) $I->grabValueFrom('.modalActualizar input[name="id_ruta"]');
    $I->llenoElCampo('.modalActualizar input[name="nombre_ruta"]', $this->rutaEditada);
    $I->llenoElCampoDeTipoDinero('.modalActualizar input[name="precio_ruta"]', '375');
    $I->llenoElCampoDeTipoDinero('.modalActualizar input[name="minimo_km_ruta"]', '1500');
    $I->llenoElCampoDeTipoDinero('.modalActualizar input[name="maximo_km_ruta"]', '6000');
    $I->envioFormularioYConfirmo('.modalActualizar button[type="submit"]', 'Ruta actualizada');

    $I->buscoEnDataTable($this->rutaEditada);
    $I->veoEnBaseDeDatosDePruebas('rutas', [
      'id_ruta' => $idRuta,
      'nombre_ruta' => $this->rutaEditada,
      'precio_ruta' => '3.75',
      'minimo_km_ruta' => '15.00',
      'maximo_km_ruta' => '60.00',
      'status' => 1,
    ]);
  }
  public function verificarEliminarRuta(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/rutas');

    $objetivo = $this->rutaEditada !== '' ? $this->rutaEditada : $this->rutaCreada;
    if ($objetivo === '') {
      $objetivo = 'RUTA ELIM QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_ruta"]', $objetivo);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_ruta"]', '200');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="minimo_km_ruta"]', '500');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="maximo_km_ruta"]', '2500');
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Ruta registrada');
    }

    $I->eliminoRegistroDeLaFila($objetivo, '.tabla-ajax', 'Ruta eliminada');
    $I->noVeoEnBaseDeDatosDePruebas('rutas', [
      'nombre_ruta' => $objetivo,
      'status' => 1,
    ]);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
