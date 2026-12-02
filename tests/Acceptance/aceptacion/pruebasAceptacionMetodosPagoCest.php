<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasAceptacionMetodosPagoCest {
  private string $metodoCreado = '';
  private string $metodoEditado = '';

  /* public function verificarListarMetodosPago(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/metodos-pago');
    $I->veoElElemento('.tabla-ajax tbody tr');
  } */
  public function verificarRegistrarMetodoPagoConRequerimientos(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/metodos-pago');

    $this->metodoCreado = 'METODO QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_metodo_pago"]', $this->metodoCreado);
    $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_moneda"]', true);
    $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_banco_emisor"]', true);
    $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_banco_receptor"]', true);
    $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_referencia"]', true);
    $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="mostrar_ecommerce"]', true);
    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');

    $I->buscoEnDataTable($this->metodoCreado);
    $I->veoEnBaseDeDatosDePruebas('metodos_pagos', [
      'nombre_metodo_pago' => $this->metodoCreado,
      'necesita_moneda' => 1,
      'necesita_banco_emisor' => 1,
      'necesita_banco_receptor' => 1,
      'necesita_referencia' => 1,
      'mostrar_ecommerce' => 1,
      'status' => 1,
    ]);
  }
  public function verificarEditarMetodoPagoYAlternarSwitches(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/metodos-pago');

    if ($this->metodoCreado === '') {
      $this->metodoCreado = 'METODO EDIT QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_metodo_pago"]', $this->metodoCreado);
      $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_moneda"]', true);
      $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="necesita_banco_emisor"]', true);
      $I->marcoODesmarcoElCheckbox('.modalRegistrar input[name="mostrar_ecommerce"]', true);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');
    }

    $this->metodoEditado = 'METODO ACT QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModalDeEditarDelRegistro($this->metodoCreado);
    $idMetodo = (string) $I->grabValueFrom('.modalActualizar input[name="id_metodo_pago"]');
    $I->llenoElCampo('.modalActualizar input[name="nombre_metodo_pago"]', $this->metodoEditado);
    $I->marcoODesmarcoElCheckbox('.modalActualizar input[name="necesita_moneda"]', true);
    $I->marcoODesmarcoElCheckbox('.modalActualizar input[name="necesita_banco_emisor"]', false);
    $I->marcoODesmarcoElCheckbox('.modalActualizar input[name="necesita_banco_receptor"]', true);
    $I->marcoODesmarcoElCheckbox('.modalActualizar input[name="necesita_referencia"]', false);
    $I->marcoODesmarcoElCheckbox('.modalActualizar input[name="mostrar_ecommerce"]', false);
    $I->envioFormularioYConfirmo('.modalActualizar button[type="submit"]', 'Actualización Exitosa');

    $I->buscoEnDataTable($this->metodoEditado);
    $I->veoEnBaseDeDatosDePruebas('metodos_pagos', [
      'id_metodo_pago' => $idMetodo,
      'nombre_metodo_pago' => $this->metodoEditado,
      'necesita_moneda' => 1,
      'necesita_banco_emisor' => 0,
      'necesita_banco_receptor' => 1,
      'necesita_referencia' => 0,
      'mostrar_ecommerce' => 0,
      'status' => 1,
    ]);
  }
  public function verificarEliminarMetodoPago(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/metodos-pago');

    $objetivo = $this->metodoEditado !== '' ? $this->metodoEditado : $this->metodoCreado;
    if ($objetivo === '') {
      $objetivo = 'METODO ELIM QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_metodo_pago"]', $objetivo);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');
    }

    $I->eliminoRegistroDeLaFila($objetivo, '.tabla-ajax', 'Eliminado');
    $I->noVeoEnBaseDeDatosDePruebas('metodos_pagos', [
      'nombre_metodo_pago' => $objetivo,
      'status' => 1,
    ]);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
