<?php

declare(strict_types=1);

namespace Tests\Acceptance\interfaz;

use Tests\Support\AcceptanceTester;

/**
 * @group anderson
 */
final class pruebasInterfazPedidosCest {
  public function verificarEntornoAdministrativoDePedidos(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tablaPedidosPendientes');

    $I->verificoElementosEnElDOM([
      '.btnTapPedidosPendientes button',
      '.btnTapPedidosRechazados button',
      '.btnTapPedidosConfirmados button',
      '.btnTapPedidosEntregados button',
      '#tapPedidosPendientes .tablaPedidosPendientes',
      '#tapPedidosRechazados .tablaPedidosRechazados',
      '#tapPedidosConfirmados .tablaPedidosConfirmados',
      '#tapPedidosEntregados .tablaPedidosEntregados',
      '.modalDetallesPedido',
      '.modalDetallesPedido .btnTapProductos',
      '.modalDetallesPedido .btnTapMedioEnvio button',
      '.modalDetallesPedido button[data-bs-target="#tapDetallesPago"]',
      '.modalDetallesPedido .btnTapCliente button',
      '.modalDetallesPedido .btnTapVendedor button',
      '.modalDetallesPedido #seccionAsignarRepartidor select[name="cedula_repartidor"]',
    ]);

    // Recorrer pestañas administrativas comprobando su visibilidad y DataTable
    $pestanasAdmin = [
      ['.btnTapPedidosRechazados button', '#tapPedidosRechazados', '.tablaPedidosRechazados'],
      ['.btnTapPedidosConfirmados button', '#tapPedidosConfirmados', '.tablaPedidosConfirmados'],
      ['.btnTapPedidosEntregados button', '#tapPedidosEntregados', '.tablaPedidosEntregados'],
      ['.btnTapPedidosPendientes button', '#tapPedidosPendientes', '.tablaPedidosPendientes'],
    ];

    foreach ($pestanasAdmin as [$btnTab, $panelTab, $tablaTab]) {
      $I->cambioDePestana($btnTab, $panelTab);
      $I->esperoQueCargueElDataTable($tablaTab);
    }

    // Si existe algún pedido en cualquiera de las tablas administrativas, verificar su modal de detalles
    $tieneVerPedido = (bool) $I->executeJS("return document.querySelector('#tapPedidosPendientes .btnVerPedido') !== null;");
    if ($tieneVerPedido) {
      $I->abroElModal('#tapPedidosPendientes .btnVerPedido', '.modalDetallesPedido');
      $I->esperoQueCargueElDataTable('.tablaProductosPedido');
      $I->cambioDePestana('.modalDetallesPedido button[data-bs-target="#tapDetallesPago"]', '#tapDetallesPago');
      $I->cambioDePestana('.modalDetallesPedido .btnTapMedioEnvio button', '#tapMedioEnvio');
      $I->cambioDePestana('.modalDetallesPedido .btnTapCliente button', '#tapClientePedido');
      $I->cierroElModal('.modalDetallesPedido .btn-close', '.modalDetallesPedido');
    }
  }
  public function verificarEntornoClienteYCarritoDePedidos(AcceptanceTester $I): void {
    $I->inicioSesion();
    $I->navegoAlModulo('/pedidos', '.tabla-ajax');

    $I->verificoElementosEnElDOM([
      '.btnTapCatalogoProductos button',
      '.btnTapPedidosRealizados button',
      '#tapCatalogoProductos .tabla-ajax',
      '#tapPedidosRealizados .tablaPedidosRealizados',
      '#cartOffcanvas',
      '#cartOffcanvas .btnTipoPago[data-tipo_pago="bs"]',
      '#cartOffcanvas .btnTipoPago[data-tipo_pago="usd"]',
      '#cartOffcanvas .btnProcesarPedido',
      '#modalPagoUbicacion',
      '#modalPagoDetalles',
      '#contenedorDetallesPago',
      '#btnConfirmarPedido',
      '#btnEliminarPedido',
    ]);

    // Revisar pestaña "Tus Pedidos"
    $I->cambioDePestana('.btnTapPedidosRealizados button', '#tapPedidosRealizados');
    $I->esperoQueCargueElDataTable('.tablaPedidosRealizados');

    // Revisar catálogo de productos e interacción con el carrito
    $I->cambioDePestana('.btnTapCatalogoProductos button', '#tapCatalogoProductos');
    $I->esperoQueCargueElDataTable('#tapCatalogoProductos .tabla-ajax');

    $hayProductosCatalogo = (bool) $I->executeJS("return document.querySelector('#tapCatalogoProductos .btnAggProdSerCarrito') !== null;");
    if ($hayProductosCatalogo) {
      $I->cliqueoElCampo('#tapCatalogoProductos .btnAggProdSerCarrito');
      $I->abroElModal('a[data-bs-target="#cartOffcanvas"]', '#cartOffcanvas');
      $I->veoElElemento('#cartOffcanvas .itemPedido');

      // Cambiar moneda a USD y volver a Bs
      $I->cliqueoElCampo('#cartOffcanvas .btnTipoPago[data-tipo_pago="usd"]');
      $I->veoElTexto('$', '#cartOffcanvas .totalesPedido .signoPrecio');
      $I->cliqueoElCampo('#cartOffcanvas .btnTipoPago[data-tipo_pago="bs"]');
      $I->veoElTexto('Bs', '#cartOffcanvas .totalesPedido .signoPrecio');

      // Incrementar, decrementar y limpiar el carrito para no dejar estado residual
      $I->cliqueoElCampo('#cartOffcanvas .itemPedido .btnSumItemPedido');
      $I->veoElTexto('2', '#cartOffcanvas .itemPedido .cantidadItemCarrito');
      $I->cliqueoElCampo('#cartOffcanvas .itemPedido .btnResItemPedido');
      $I->veoElTexto('1', '#cartOffcanvas .itemPedido .cantidadItemCarrito');
      $I->cliqueoElCampo('#cartOffcanvas .itemPedido .btnEliItemPedido');
      $I->veoElElemento('#cartOffcanvas .carritoVacio');
      $I->cierroElModal('#cartOffcanvas .btn-close', '#cartOffcanvas');
    }
  }
  public function cierroLaSesion(AcceptanceTester $I): void {
    $I->cierroSesion();
  }
}
