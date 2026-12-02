<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasAceptacionEmpresasEnviosCest {
  private string $empresaCreada = '';
  private string $empresaEditada = '';

  public function verificarListarEmpresasEnvios(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/empresasEnvios');
    $I->veoElElemento('.tabla-ajax tbody tr');
  }
  public function verificarRegistrarEmpresaEnvios(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/empresasEnvios');

    $this->empresaCreada = 'EMPRESA QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="nombre_empresa"]', $this->empresaCreada);
    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Empresa registrada');

    $I->buscoEnDataTable($this->empresaCreada);
    $I->veoEnBaseDeDatosDePruebas('empresas_envios', [
      'nombre_empresa' => $this->empresaCreada,
      'status' => 1,
    ]);
  }
  public function verificarEditarEmpresaEnvios(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/empresasEnvios');

    if ($this->empresaCreada === '') {
      $this->empresaCreada = 'EMPRESA EDIT QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_empresa"]', $this->empresaCreada);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Empresa registrada');
    }

    $this->empresaEditada = 'EMPRESA ACT QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModalDeEditarDelRegistro($this->empresaCreada);
    $idEmpresa = (string) $I->grabValueFrom('.modalActualizar input[name="id_empresa_envios"]');
    $I->llenoElCampo('.modalActualizar input[name="nombre_empresa"]', $this->empresaEditada);
    $I->envioFormularioYConfirmo('.modalActualizar button[type="submit"]', 'Empresa de envíos actualizada');

    $I->buscoEnDataTable($this->empresaEditada);
    $I->veoEnBaseDeDatosDePruebas('empresas_envios', [
      'id_empresa_envios' => $idEmpresa,
      'nombre_empresa' => $this->empresaEditada,
      'status' => 1,
    ]);

  }
  public function verificarEliminarEmpresaEnvios(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/empresasEnvios');

    $objetivo = $this->empresaEditada !== '' ? $this->empresaEditada : $this->empresaCreada;
    if ($objetivo === '') {
      $objetivo = 'EMPRESA ELIM QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="nombre_empresa"]', $objetivo);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Empresa registrada');
    }

    $I->eliminoRegistroDeLaFila($objetivo, '.tabla-ajax', 'Empresa eliminada');
    $I->noVeoEnBaseDeDatosDePruebas('empresas_envios', [
      'nombre_empresa' => $objetivo,
      'status' => 1,
    ]);
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
