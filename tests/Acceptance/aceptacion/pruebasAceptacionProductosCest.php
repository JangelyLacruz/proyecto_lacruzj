<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 * @group corregir
 */
final class pruebasAceptacionProductosCest {
  private string $productoSimple = '';
  private string $productoFabricado = '';
  private string $productoEditado = '';

  
  public function verificarListarProductosYMetricasDashboard(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');
    $I->veoElElemento('#metricasDashboard .totalProdDashboard');
    $I->veoElElemento('#metricasDashboard .valorTotalInventario');
    $I->veoElElemento('#metricasDashboard .nroProdStockCriticos');
    $I->veoElElemento('.tabla-ajax tbody tr');
  }
  public function verificarRegistrarProductoSimpleConPresentaciones(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');

    $this->productoSimple = 'PROD SIMPLE QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_unidad_medida"]', 2);
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_categoria_producto"]', 2);
    $I->veoElElemento('.modalRegistrar .contenedor-presentaciones .card-presentacion');

    // Seleccionar categoría NO fabricada (sin materias primas)
    $idCatNoFab = $I->executeJS("
      return $('.modalRegistrar .selectCategoriaProducto option[data-fabricado=\"0\"]').val();
    ");
    $I->assertNotSame('', $idCatNoFab, 'Debe existir al menos una categoría que no requiera materias primas.');
    $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatNoFab]);
    $I->assertFalse($I->veoSiElElementoSePuedeVer('.modalRegistrar .campos-fabricado'));

    $I->llenoElCampo('.modalRegistrar input[name="nombre_producto"]', $this->productoSimple);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_producto"]', '3000');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_minimo_producto"]', '500');
    $I->seleccionoLaOpcionDinamica('.modalRegistrar select[name="id_unidad_medida"]', 1);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_producto"]', '450');

    // Activar primera presentación, mostrar en ecommerce y adjuntar imagen
    $I->cliqueoElCampo('.modalRegistrar .filaPresentacion:first-child .card-presentacion');
    $I->veoElElemento('.modalRegistrar .filaPresentacion:first-child .btnMEPresentacion');
    $I->cliqueoElCampo('.modalRegistrar .filaPresentacion:first-child .btnMEPresentacion');
    $I->abjuntoElArchivoAlCampoHTML('.modalRegistrar .filaPresentacion:first-child .inputFotoPresentacion', 'src/assets/images/logo.png');

    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Producto registrado');

    $I->buscoEnDataTable($this->productoSimple);
    $I->veoEnBaseDeDatosDePruebas('productos', [
      'nombre_producto' => $this->productoSimple,
      'precio_producto' => '4.50',
      'status' => 1,
    ]);

    $idProd = (string) $I->obtengoDeBaseDeDatosDePruebas('productos', 'id_producto', [
      'nombre_producto' => $this->productoSimple,
      'status' => 1,
    ]);
    $I->veoEnBaseDeDatosDePruebas('presentaciones_productos', [
      'id_producto' => $idProd,
      'mostrar_ecommerce' => 1,
      'status' => 1,
    ]);
  }
  public function verificarRegistrarProductoFabricadoConMateriasPrimas(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');

    $this->productoFabricado = 'PROD FAB QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_unidad_medida"]', 2);
    $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_categoria_producto"]', 2);
    $I->veoElElemento('.modalRegistrar .contenedor-presentaciones .card-presentacion');

    // Seleccionar categoría fabricada (muestra tabla de materias primas)
    $idCatFab = (string) $I->executeJS("
      const opt = Array.from(document.querySelectorAll('.modalRegistrar select[name=\"id_categoria_producto\"] option'))
        .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '1');
      return opt ? opt.value : '';
    ");
    $I->assertNotSame('', $idCatFab, 'Debe existir al menos una categoría fabricada.');
    $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatFab]);
    $I->veoElElemento('.modalRegistrar .campos-fabricado');

    $I->llenoElCampo('.modalRegistrar input[name="nombre_producto"]', $this->productoFabricado);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_producto"]', '2000');
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_minimo_producto"]', '500');
    $I->seleccionoLaOpcionDinamica('.modalRegistrar select[name="id_unidad_medida"]', 1);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_producto"]', '600');

    // Probar agregar dos filas de materias primas y eliminar una (bifurcación)
    $I->cliqueoElCampo('.modalRegistrar #btnAgregarMateriaPrima');
    $I->esperoLasOpcionesDelSelect('.modalRegistrar .cuerpoTablaMateriasPrimas tr:nth-child(1) .select-materia-prima', 2);
    $I->seleccionoLaOpcionDinamica('.modalRegistrar .cuerpoTablaMateriasPrimas tr:nth-child(1) .select-materia-prima', 1);
    $I->llenoElCampoDeTipoDinero('.modalRegistrar .cuerpoTablaMateriasPrimas tr:nth-child(1) .input-cantidad-materia', '200');

    $I->cliqueoElCampo('.modalRegistrar #btnAgregarMateriaPrima');
    $I->veoElElemento('.modalRegistrar .cuerpoTablaMateriasPrimas tr:nth-child(2)');
    $I->cliqueoElCampo('.modalRegistrar .cuerpoTablaMateriasPrimas tr:nth-child(2) .btn-eliminar-materia');
    $I->esperoQueCargueElJS();

    // Seleccionar todas las presentaciones y activar ecommerce en la primera
    $I->cliqueoElCampo('.modalRegistrar .btn-seleccionar-todas');
    $I->cliqueoElCampo('.modalRegistrar .filaPresentacion:first-child .btnMEPresentacion');

    $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Producto registrado');

    $I->buscoEnDataTable($this->productoFabricado);
    $idProdFab = (string) $I->obtengoDeBaseDeDatosDePruebas('productos', 'id_producto', [
      'nombre_producto' => $this->productoFabricado,
      'status' => 1,
    ]);
    $I->assertNotSame('', $idProdFab);
    $I->veoEnBaseDeDatosDePruebas('materias_primas_productos', [
      'id_producto' => $idProdFab,
      'status' => 1,
    ]);
  }
  public function verificarConsultarPresentacionesDeProducto(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');

    $objetivo = $this->productoSimple !== '' ? $this->productoSimple : $this->productoFabricado;
    if ($objetivo !== '') {
      $I->buscoEnDataTable($objetivo);
    }

    $I->abroElModal('.tabla-ajax tbody tr .btnVer', '.modalVerPresentaciones');
    $I->esperoQueCargueElDataTable('.tabla-presentaciones');
    $I->veoElElemento('.tabla-presentaciones tbody tr');
    $I->cierroElModal('.modalVerPresentaciones button[data-bs-dismiss="modal"]', '.modalVerPresentaciones');
  }
  public function verificarEditarProductoYBifurcaciones(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');

    // Si se ejecuta aislado, creamos un producto simple primero
    if ($this->productoSimple === '') {
      $this->productoSimple = 'PROD EDIT QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_unidad_medida"]', 2);
      $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_categoria_producto"]', 2);
      $idCatNoFab = (string) $I->executeJS("
        const opt = Array.from(document.querySelectorAll('.modalRegistrar select[name=\"id_categoria_producto\"] option'))
          .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '0');
        return opt ? opt.value : '';
      ");
      $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatNoFab]);
      $I->llenoElCampo('.modalRegistrar input[name="nombre_producto"]', $this->productoSimple);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_producto"]', '1500');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_minimo_producto"]', '500');
      $I->seleccionoLaOpcionDinamica('.modalRegistrar select[name="id_unidad_medida"]', 1);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_producto"]', '300');
      $I->cliqueoElCampo('.modalRegistrar .filaPresentacion:first-child .card-presentacion');
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Producto registrado');
    }

    $this->productoEditado = 'PROD ACT QA ' . strtoupper(bin2hex(random_bytes(3)));

    $I->abroElModalDeEditarDelRegistro($this->productoSimple);
    $I->esperoQueCargueElJS();
    $idProducto = (string) $I->grabValueFrom('.modalActualizar input[name="id_producto"]');

    // Cambiar nombre, precio, stock, convertirlo a categoría fabricada y agregar materia prima
    $I->llenoElCampo('.modalActualizar input[name="nombre_producto"]', $this->productoEditado);
    $I->llenoElCampoDeTipoDinero('.modalActualizar input[name="stock_producto"]', '4000');
    $I->llenoElCampoDeTipoDinero('.modalActualizar input[name="precio_producto"]', '725');
    $I->seleccionoLaOpcion('.modalActualizar select[name="mostrar_ecommerce"]', ['value' => '1']);

    $idCatFab = (string) $I->executeJS("
      const opt = Array.from(document.querySelectorAll('.modalActualizar select[name=\"id_categoria_producto\"] option'))
        .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '1');
      return opt ? opt.value : '';
    ");
    if ($idCatFab !== '') {
      $I->seleccionoLaOpcion('.modalActualizar select[name="id_categoria_producto"]', ['value' => $idCatFab]);
      $I->veoElElemento('.modalActualizar .campos-fabricado');
      $I->cliqueoElCampo('.modalActualizar #btnAgregarMateriaPrima');
      $I->esperoLasOpcionesDelSelect('.modalActualizar .cuerpoTablaMateriasPrimas tr:first-child .select-materia-prima', 2);
      $I->seleccionoLaOpcionDinamica('.modalActualizar .cuerpoTablaMateriasPrimas tr:first-child .select-materia-prima', 1);
      $I->llenoElCampoDeTipoDinero('.modalActualizar .cuerpoTablaMateriasPrimas tr:first-child .input-cantidad-materia', '150');
    }

    // Reconfigurar presentaciones: deseleccionar todas y seleccionar la segunda presentación
    $I->cliqueoElCampo('.modalActualizar .btn-deseleccionar-todas');
    $I->cliqueoElCampo('.modalActualizar .filaPresentacion:nth-child(2) .card-presentacion');
    $I->cliqueoElCampo('.modalActualizar .filaPresentacion:nth-child(2) .btnMEPresentacion');

    $I->envioFormularioYConfirmo('.modalActualizar button[type="submit"]', 'Producto actualizado');

    $I->buscoEnDataTable($this->productoEditado);
    $I->veoEnBaseDeDatosDePruebas('productos', [
      'id_producto' => $idProducto,
      'nombre_producto' => $this->productoEditado,
      'precio_producto' => '7.25',
      'status' => 1,
    ]);
    if ($idCatFab !== '') {
      $I->veoEnBaseDeDatosDePruebas('materias_primas_productos', [
        'id_producto' => $idProducto,
        'status' => 1,
      ]);
    }
  }
  /* public function verificarEliminarProducto(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/productos');

    $productosAEliminar = array_values(array_filter([
      $this->productoEditado !== '' ? $this->productoEditado : $this->productoSimple,
      $this->productoFabricado,
    ]));

    if (empty($productosAEliminar)) {
      $nombreTemp = 'PROD ELIM QA ' . strtoupper(bin2hex(random_bytes(3)));
      $I->abroElModal('button[data-bs-target=".modalRegistrar"]', '.modalRegistrar');
      $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_unidad_medida"]', 2);
      $I->esperoLasOpcionesDelSelect('.modalRegistrar select[name="id_categoria_producto"]', 2);
      $idCatNoFab = (string) $I->executeJS("
        const opt = Array.from(document.querySelectorAll('.modalRegistrar select[name=\"id_categoria_producto\"] option'))
          .find(o => o.value !== '' && o.getAttribute('data-fabricado') === '0');
        return opt ? opt.value : '';
      ");
      $I->seleccionoLaOpcion('.modalRegistrar select[name="id_categoria_producto"]', ['value' => $idCatNoFab]);
      $I->llenoElCampo('.modalRegistrar input[name="nombre_producto"]', $nombreTemp);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_producto"]', '1000');
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="stock_minimo_producto"]', '500');
      $I->seleccionoLaOpcionDinamica('.modalRegistrar select[name="id_unidad_medida"]', 1);
      $I->llenoElCampoDeTipoDinero('.modalRegistrar input[name="precio_producto"]', '200');
      $I->cliqueoElCampo('.modalRegistrar .filaPresentacion:first-child .card-presentacion');
      $I->envioFormularioYConfirmo('.modalRegistrar button[type="submit"]', 'Producto registrado');
      $productosAEliminar[] = $nombreTemp;
    }

    foreach ($productosAEliminar as $nombreProducto) {
      $I->eliminoRegistroDeLaFila($nombreProducto, '.tabla-ajax', 'Eliminado');
      $I->noVeoEnBaseDeDatosDePruebas('productos', [
        'nombre_producto' => $nombreProducto,
        'status' => 1,
      ]);
    }
  } */
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
