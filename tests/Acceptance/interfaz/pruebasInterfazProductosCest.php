<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazProductosCest {
  public function verificarElementosYBifurcacionesDeProductos(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');
    $I->veoElElemento('#metricasDashboard', 15);

    $I->verificoElementosEnElDOM([
      '#metricasDashboard',
      'button[data-bs-target=".modalRegistrar"]',
      '.tabla-ajax',
      '.modalRegistrar',
      '.modalRegistrar input[name="nombre_producto"]',
      '.modalRegistrar input[name="stock_producto"]',
      '.modalRegistrar input[name="stock_minimo_producto"]',
      '.modalRegistrar select[name="id_unidad_medida"]',
      '.modalRegistrar select[name="id_categoria_producto"]',
      '.modalRegistrar input[name="precio_producto"]',
      '.modalRegistrar .precioProductoBCV',
      '.modalRegistrar .btn-seleccionar-todas',
      '.modalRegistrar .btn-deseleccionar-todas',
      '.modalRegistrar .contenedor-presentaciones',
      '.modalRegistrar button[type="submit"]',
      '.modalRegistrar button[data-bs-dismiss="modal"]',
      '.modalActualizar',
      '.modalActualizar select[name="mostrar_ecommerce"]',
      '.modalVerPresentaciones',
      '.modalVerPresentaciones .tabla-presentaciones',
    ]);

    // Abrir modal registrar y esperar que carguen selects y tarjetas de presentaciones
    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_unidad_medida"]', 2);
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_categoria_producto"]', 2);
    $I->veoElElemento('.modalRegistrar .contenedor-presentaciones .card-presentacion');

    $I->llenoElCampo('.modalRegistrar input[name="nombre_producto"]', 'PRODUCTO INTERFAZ QA');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_producto"]', '2500');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_minimo_producto"]', '500');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_producto"]', '350');
    $I->seleccionoLaOpcionDinamica('.modalRegistrar select[name="id_unidad_medida"]', 1);

    // Bifurcación 1: Categoría NO fabricada oculta materias primas
    $idCatNoFab = (string) $I->executeJS("
      const opt = Array.from(document.querySelectorAll('.modalRegistrar select[name=\"id_categoria_producto\"] option'))
        .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '0');
      return opt ? opt.value : '';
    ");
    if ($idCatNoFab !== '') {
      $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatNoFab]);
      $I->assertFalse($I->veoSiElElementoSePuedeVer('.modalRegistrar .campos-fabricado'));
    }

    // Bifurcación 2: Categoría fabricada muestra materias primas y permite agregar/quitar filas
    $idCatFab = (string) $I->executeJS("
      const opt = Array.from(document.querySelectorAll('.modalRegistrar select[name=\"id_categoria_producto\"] option'))
        .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '1');
      return opt ? opt.value : '';
    ");
    if ($idCatFab !== '') {
      $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatFab]);
      $I->veoElElemento('.modalRegistrar .campos-fabricado');
      $I->cliqueoElCampo('.modalRegistrar #btnAgregarMateriaPrima');
      $I->esperoLasOpcionesDelSelect('.modalRegistrar .cuerpoTablaMateriasPrimas .select-materia-prima', 2);
      $I->seleccionoLaOpcionDinamica('.modalRegistrar .cuerpoTablaMateriasPrimas .select-materia-prima', 1);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar .cuerpoTablaMateriasPrimas .input-cantidad-materia', '150');
      $I->cliqueoElCampo('.modalRegistrar .cuerpoTablaMateriasPrimas .btn-eliminar-materia');
    }

    // Bifurcación 3: Seleccionar todas / deseleccionar todas las presentaciones y toggle ecommerce
    $I->cliqueoElCampo('.modalRegistrar .btn-seleccionar-todas');
    $I->veoElElemento('.modalRegistrar .card-presentacion .botoneraMEI .btnMEPresentacion');
    $I->cliqueoElCampo('.modalRegistrar .card-presentacion .btnMEPresentacion');
    $I->veoElElemento('.modalRegistrar .card-presentacion .btnMEPresentacion.btn-success');
    $I->cliqueoElCampo('.modalRegistrar .btn-deseleccionar-todas');

    $I->cierroElModal('.modalRegistrar button[data-bs-dismiss="modal"]', '.modalRegistrar');

    // Probar modal ver presentaciones y modal actualizar si existen registros
    $hayProducto = (bool) $I->executeJS("return document.querySelector('.tabla-ajax tbody tr .btnVer') !== null;");
    if ($hayProducto) {
      $I->abroElModal('.tabla-ajax tbody tr .btnVer', '.modalVerPresentaciones');
      $I->esperoQueCargueElDataTable('.tabla-presentaciones');
      $I->cierroElModal('.modalVerPresentaciones button[data-bs-dismiss="modal"]', '.modalVerPresentaciones');

      $I->abroElModal('.tabla-ajax tbody tr .botonEditar', '.modalActualizar');
      $nombreCargado = (string) $I->grabValueFrom('.modalActualizar input[name="nombre_producto"]');
      $I->assertNotSame('', trim($nombreCargado), 'El modal de edición debe precargar el nombre del producto.');
      $I->cierroElModal('.modalActualizar button[data-bs-dismiss="modal"]', '.modalActualizar');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
