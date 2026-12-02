<?php

declare(strict_types=1);

namespace Tests\Acceptance\aceptacion;

use Tests\Support\AcceptanceTester;
use src\modelos\productosModelo;

/**
 * @group anderson
 * @group corregir
 */
final class pruebasAceptacionPedidosCest {
  private string $idPedidoClienteCreado = '';

  private function cierroLasNotificacionesNotifier(AcceptanceTester $I) {
    $I->cliqueoElCampo('.notifier .notifier-close');
    $I->waitForElementNotVisible('.notifier-close');
  }
  private function asegurarProductosDisponibles(AcceptanceTester $I, int $stockMinimo = 1): void {

    $objProductos = new productosModelo();
    $productosBD = $objProductos->seleccionarProductos([
      'tipoConsulta' => 'ecommerce'
    ]);

    $hayUnoConSuficienteStock = false;
    $idPrimerProducto = '';
    $productoQueTiene = [];

    $i = 0;
    foreach ($productosBD as $producto) {
      if ($i == 0) {
        $idPrimerProducto = $producto['id_producto'];
        $i++;
      }
      if (
        (float)$producto['stock_producto'] >= ((float)$stockMinimo * (float)$producto['cantidad_pmp'])
        && $producto['status'] != 0
      ) {
        $productoQueTiene = $producto;
        $I->comment(
          'id del que tiene: ' .
            $producto['id_presentacion_producto'] .
            ' Su stock: ' .
            $producto['stock_producto'] .
            ' su idProducto: ' .
            $producto['id_producto']
        );
        $hayUnoConSuficienteStock = true;
        break;
      }
    }
    $I->comment('producto: ' . ($productoQueTiene['id_producto'] ?? 'no hay'));
    if (!$hayUnoConSuficienteStock) {
      $resultado = $objProductos->modificarStock($idPrimerProducto, $stockMinimo, null, true);
      $I->comment('Resultado: ' . $resultado);
      $I->assertIsNotString($resultado, 'No se pudo realizar la actualización de stock del producto, error: ' . $resultado);
    }
    $I->comment('Hay uno con suficiente stock: ' . (string)$hayUnoConSuficienteStock);
    $I->recargoLaPagina();
  }
  private function seleccionarProductoDelCarrito(AcceptanceTester $I, int $stockMinimo = 1) {
    $this->asegurarProductosDisponibles($I, $stockMinimo);
    $I->cambioDePestana('.btnTapCatalogoProductos button', '#tapCatalogoProductos');
    $I->esperoQueCargueElDataTable('#tapCatalogoProductos .tabla-ajax');
    $hayUnoVisible = $I->veoSiElElementoSePuedeVer('#tapCatalogoProductos .tabla-ajax tbody tr:has(.fi-rr-check-circle)');
    while (!$hayUnoVisible) {
      $I->cliqueoElCampo('#tapCatalogoProductos .dt-paging-button.page-item:not(.disabled) .page-link.next');
      $hayUnoVisible = $I->veoSiElElementoSePuedeVer('#tapCatalogoProductos .tabla-ajax tbody tr:has(.fi-rr-check-circle)');
    }
    $I->cliqueoElCampo('#tapCatalogoProductos tr:has(.fi-rr-check-circle) .btnAggProdSerCarrito');
  }
  private function registrarPedidoDesdeCatalogo(AcceptanceTester $I): string {
    $this->seleccionarProductoDelCarrito($I);
    $I->abroElModal('a[data-bs-target="#cartOffcanvas"]', '#cartOffcanvas');
    $I->veoElElemento('#cartOffcanvas .itemPedido');
    $I->cliqueoElCampo('#cartOffcanvas .btnTipoPago[data-tipo_pago="bs"]');

    // Simular permiso y coordenadas GPS en Barquisimeto cerca de la empresa para evitar bloqueos nativos
    $I->simuloGeolocalizacionEnNavegador(10.0666, -69.3175);
    $I->cliqueoElCampo('#cartOffcanvas .btnProcesarPedido');

    $I->veoElElemento('#modalPagoUbicacion');
    $I->waitForJS("
      const km = document.querySelector('#inputKilometrosTotales');
      const dir = document.querySelector('#inputDireccionEnvio');
      return km && km.value !== '' && dir && dir.value !== '';
    ", 25);

    $I->cliqueoElCampo('#modalPagoUbicacion button[data-bs-target="#modalPagoDetalles"]');
    $I->veoElElemento('#modalPagoDetalles');
    $baseSelector = '#modalPagoDetalles #contenedorDetallesPago ';
    $I->seleccionoLaOpcion($baseSelector . '.selectMetodoPagoPedido', ['text' => 'TRANSFERENCIA']);

    $montoPagarBs = $I->executeJS("return $('#modalPagoDetalles .sumaTotalPedido').text();");
    $I->llenoElCampoDeTipoDinero($baseSelector . '.inputMontoPagoPedido', $montoPagarBs);
    $I->llenoElCampo($baseSelector . '.inputReferenciaPagoPedido', '123456');
    $I->seleccionoLaOpcion($baseSelector . '.selectBancoEmisorPagoPedido', ['value' => '2853']);
    $I->seleccionoLaOpcion($baseSelector . '.selectBancoReceptorPagoPedido', ['value' => '2853']);
    $I->abjuntoElArchivoAlCampoHTML('#modalPagoDetalles #inputComprobantes', 'src/assets/images/logo.png');

    $I->envioFormularioYConfirmo('#btnConfirmarPedido', 'Pedido Registrado', 25);

    $idPedido = (string) $I->ejecutoSqlEnBaseDeDatosDePruebas(
      "SELECT id_orden_entrega_presupuesto 
      FROM ordenes_entregas_presupuestos 
      WHERE rif_cedula_cliente = :ced 
      AND status = 5 
      ORDER BY fecha_orden_entrega_presupuesto DESC 
      LIMIT 1",
      [':ced' => 'V30485684']
    )[0]['id_orden_entrega_presupuesto'] ?? '';

    $I->assertNotSame('', $idPedido, 'El pedido registrado debe existir en ordenes_entregas_presupuestos con status 5.');
    $I->esperoQueElElementoNoEsteVisible('#modalPagoDetalles');
    if ($I->veoSiElElementoSePuedeVer('#modalPagoUbicacion')) {
      $I->cierroElModal('#modalPagoUbicacion .btn-close', '#modalPagoUbicacion');
    };
    $this->cierroLasNotificacionesNotifier($I);
    return $idPedido;
  }
  /* private function obtenerOGenerarPedidoEnEstado(AcceptanceTester $I, int $status): string {
    $filas = $I->ejecutoSqlEnBaseDeDatosDePruebas(
      "SELECT oep.id_orden_entrega_presupuesto
       FROM ordenes_entregas_presupuestos AS oep
       INNER JOIN deliveries AS d ON d.id_orden_entrega_presupuesto = oep.id_orden_entrega_presupuesto
       WHERE oep.status = :status
       ORDER BY oep.fecha_orden_entrega_presupuesto DESC
       LIMIT 1",
      [':status' => $status]
    );
    if (!empty($filas[0]['id_orden_entrega_presupuesto'])) {
      return (string) $filas[0]['id_orden_entrega_presupuesto'];
    }

    $idPendiente = $this->registrarPedidoDesdeCatalogo($I);
    if ($status === 7) {
      // Asignar repartidor para llevarlo a estado confirmado (7)
      $I->cliqueoElCampo('.btnTapPedidosPendientes button');
      $I->buscoEnDataTable($idPendiente, '.tablaPedidosPendientes');
      $I->abroElModal('.tablaPedidosPendientes tbody tr .btnVerPedido', '.modalDetallesPedido');
      $I->cliqueoElCampo('.modalDetallesPedido .btnTapMedioEnvio button');
      $I->esperoLasOpcionesDelSelect('#seccionAsignarRepartidor select[name="cedula_repartidor"]', 2);
      $I->seleccionoLaOpcionDinamica('#seccionAsignarRepartidor select[name="cedula_repartidor"]', 1);
      $I->envioFormularioYConfirmo('#seccionAsignarRepartidor button[type="submit"]', 'Asiganción Exitosa');
      $this->cierroLasNotificacionesNotifier($I);
    }
    return $idPendiente;
  } */
  public function verificarAgregarYModificarCarritoComoCliente(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');
    $this->seleccionarProductoDelCarrito($I, 2);
    $I->abroElModal('a[data-bs-target="#cartOffcanvas"]', '#cartOffcanvas');
    $I->veoElElemento('#cartOffcanvas .itemPedido');
    $I->cliqueoElCampo('#cartOffcanvas .itemPedido .btnSumItemPedido');
    $I->veoElTexto('2', '#cartOffcanvas .itemPedido .cantidadItemCarrito');
    $I->cliqueoElCampo('#cartOffcanvas .itemPedido .btnEliItemPedido');
    $I->veoElElemento('#cartOffcanvas .carritoVacio');
    $I->cierroElModal('#cartOffcanvas .btn-close', '#cartOffcanvas');
  }
  /* public function verificarRegistrarPedidoCompletoComoCliente(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');
    $this->idPedidoClienteCreado = $this->registrarPedidoDesdeCatalogo($I);

    $I->veoEnBaseDeDatosDePruebas('ordenes_entregas_presupuestos', [
      'id_orden_entrega_presupuesto' => $this->idPedidoClienteCreado,
      'status' => 5,
    ]);
    $I->veoEnBaseDeDatosDePruebas('productos_ordenes_entregas_presupuestos', [
      'id_orden_entrega_presupuesto' => $this->idPedidoClienteCreado,
      'status' => 1,
    ]);
    $I->veoEnBaseDeDatosDePruebas('pagos', [
      'id_orden_entrega_presupuesto' => $this->idPedidoClienteCreado,
      'status' => 1,
    ]);
    $I->veoEnBaseDeDatosDePruebas('deliveries', [
      'id_orden_entrega_presupuesto' => $this->idPedidoClienteCreado,
      'status' => 1,
    ]);

    $I->cliqueoElCampo('.btnTapPedidosRealizados button');
    $I->buscoEnDataTable($this->idPedidoClienteCreado, '.tablaPedidosRealizados');
  } */
  /* public function verificarConsultarDetallesDePedidoAdministrativo(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');

    $idPedido = $this->idPedidoClienteCreado !== ''
      ? $this->idPedidoClienteCreado
      : $this->obtenerOGenerarPedidoEnEstado($I, 5);

    $I->cliqueoElCampo('.btnTapPedidosPendientes button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosPendientes');
    $I->abroElModal('.tablaPedidosPendientes tbody tr .btnVerPedido', '.modalDetallesPedido');
    $I->esperoQueCargueElDataTable('.tablaProductosPedido');
    $I->veoElElemento('.tablaProductosPedido tbody tr');

    $I->cliqueoElCampo('.modalDetallesPedido button[data-bs-target="#tapDetallesPago"]');
    $I->esperoQueCargueElDataTable('.tablaDetallesPagosPedido');
    $I->cambioDePestana('.modalDetallesPedido .btnTapMedioEnvio button', '#tapMedioEnvio');
    $I->cambioDePestana('.modalDetallesPedido .btnTapCliente button', '#tapClientePedido');
    $I->cierroElModal('.modalDetallesPedido .btn-close', '.modalDetallesPedido');
  } */
  /* public function verificarAsignarRepartidorYConfirmarPedidoAdministrativo(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');

    // Garantizar un pedido pendiente sin repartidor asignado
    $filasSinRepartidor = $I->ejecutoSqlEnBaseDeDatosDePruebas(
      "SELECT oep.id_orden_entrega_presupuesto
        FROM ordenes_entregas_presupuestos AS oep
        INNER JOIN deliveries AS d ON d.id_orden_entrega_presupuesto = oep.id_orden_entrega_presupuesto
        WHERE oep.status = 5 AND d.cedula_repartidor IS NULL
        ORDER BY oep.fecha_orden_entrega_presupuesto DESC
        LIMIT 1"
    );
    $idPedido = !empty($filasSinRepartidor[0]['id_orden_entrega_presupuesto'])
      ? (string) $filasSinRepartidor[0]['id_orden_entrega_presupuesto']
      : $this->registrarPedidoDesdeCatalogo($I);

    $I->cliqueoElCampo('.btnTapPedidosPendientes button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosPendientes');
    $I->abroElModal('.tablaPedidosPendientes tbody tr .btnVerPedido', '.modalDetallesPedido');
    $I->cliqueoElCampo('.modalDetallesPedido .btnTapMedioEnvio button');
    $I->veoElElemento('#seccionAsignarRepartidor');
    $I->esperoLasOpcionesDelSelect('#seccionAsignarRepartidor select[name="cedula_repartidor"]', 2);
    $cedulaRepartidor = $I->seleccionoLaOpcionDinamica('#seccionAsignarRepartidor select[name="cedula_repartidor"]', 1);
    $I->envioFormularioYConfirmo('#seccionAsignarRepartidor button[type="submit"]', 'Asiganción Exitosa');

    $I->veoEnBaseDeDatosDePruebas('ordenes_entregas_presupuestos', [
      'id_orden_entrega_presupuesto' => $idPedido,
      'status' => 7,
    ]);
    $I->veoEnBaseDeDatosDePruebas('deliveries', [
      'id_orden_entrega_presupuesto' => $idPedido,
      'cedula_repartidor' => $cedulaRepartidor,
    ]);

    $I->cliqueoElCampo('.btnTapPedidosConfirmados button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosConfirmados');
  } */
  /* public function verificarDespacharPedidoConfirmadoAdministrativo(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');

    $idPedido = $this->obtenerOGenerarPedidoEnEstado($I, 7);

    $I->cliqueoElCampo('.btnTapPedidosConfirmados button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosConfirmados');
    $I->envioFormularioYConfirmo('.tablaPedidosConfirmados tbody tr .btnCambiarEstadoPedido', 'Actualización exitosa');


    $I->veoEnBaseDeDatosDePruebas('ordenes_entregas_presupuestos', [
      'id_orden_entrega_presupuesto' => $idPedido,
      'status' => 8,
    ]);

    $I->cliqueoElCampo('.btnTapPedidosEntregados button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosEntregados');
  } */
  public function verificarCancelarPedidoPendienteAdministrativo(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');

    $idPedido = $this->registrarPedidoDesdeCatalogo($I);

    $I->cliqueoElCampo('.btnTapPedidosPendientes button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosPendientes');
    $I->envioFormularioYConfirmo('.tablaPedidosPendientes tbody tr .btnCambiarEstadoPedido', 'Actualización exitosa');

    $I->veoEnBaseDeDatosDePruebas('ordenes_entregas_presupuestos', [
      'id_orden_entrega_presupuesto' => $idPedido,
      'status' => 6,
    ]);

    $I->cliqueoElCampo('.btnTapPedidosRechazados button');
    $I->buscoEnDataTable($idPedido, '.tablaPedidosRechazados');
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
