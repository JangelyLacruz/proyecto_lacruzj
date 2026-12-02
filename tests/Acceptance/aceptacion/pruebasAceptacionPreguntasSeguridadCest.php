<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasAceptacionPreguntasSeguridadCest {
  private string $preguntaCreada = '';
  private string $preguntaEditada = '';

  public function verificarListarPreguntasSeguridad(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/preguntas-seguridad');
    $I->veoElElemento('.tabla-ajax tbody tr');
  }
  public function verificarRegistrarPreguntaSeguridad(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/preguntas-seguridad');

    $this->preguntaCreada = 'Pregunta QA ' . strtoupper(bin2hex(random_bytes(3))) . '?';

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->llenoElCampo('.modalRegistrar input[name="texto_pregunta"]', $this->preguntaCreada);
    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');

    $I->buscoEnDataTable($this->preguntaCreada);
    $I->veoEnBaseDeDatosDePruebas('preguntas_seguridad', [
      'texto_pregunta' => $this->preguntaCreada,
      'status' => 1,
    ], 'seguridad');
  }
  public function verificarEditarPreguntaSeguridad(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/preguntas-seguridad');

    if ($this->preguntaCreada === '') {
      $this->preguntaCreada = 'Pregunta Editar QA ' . strtoupper(bin2hex(random_bytes(3))) . '?';
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="texto_pregunta"]', $this->preguntaCreada);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');
    }

    $this->preguntaEditada = 'Pregunta Editada QA ' . strtoupper(bin2hex(random_bytes(3))) . '?';

    $I->abroElModalDeEditarDelRegistro($this->preguntaCreada);
    $idPregunta = (string) $I->grabValueFrom('.modalActualizar input[name="id_pregunta"]');
    $I->llenoElCampo('.modalActualizar input[name="texto_pregunta"]', $this->preguntaEditada);
    $I->envioFormularioYConfirmo('.modalActualizar button[type="submit"]', 'Actualización Exitosa');

    $I->buscoEnDataTable($this->preguntaEditada);
    $I->veoEnBaseDeDatosDePruebas('preguntas_seguridad', [
      'id_pregunta' => $idPregunta,
      'texto_pregunta' => $this->preguntaEditada,
      'status' => 1,
    ], 'seguridad');
  }
  public function verificarEliminarPreguntaSeguridad(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/preguntas-seguridad');

    $objetivo = $this->preguntaEditada !== '' ? $this->preguntaEditada : $this->preguntaCreada;
    if ($objetivo === '') {
      $objetivo = 'Pregunta Eliminar QA ' . strtoupper(bin2hex(random_bytes(3))) . '?';
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->llenoElCampo('.modalRegistrar input[name="texto_pregunta"]', $objetivo);
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Registro Exitoso');
    }

    $I->eliminoRegistroDeLaFila($objetivo, '.tabla-ajax', 'Pregunta eliminada');
    $I->noVeoEnBaseDeDatosDePruebas('preguntas_seguridad', [
      'texto_pregunta' => $objetivo,
      'status' => 1,
    ], 'seguridad');
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
