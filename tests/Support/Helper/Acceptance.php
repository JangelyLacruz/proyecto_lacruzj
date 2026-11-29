<?php

namespace Tests\Support\Helper;

use Codeception\Module\WebDriver;

// ¡Aquí está la clave!: Debe extender de \Codeception\Module
class Acceptance extends \Codeception\Module {
  private ?WebDriver $webdriver = null;

  private function getWebDriver(): WebDriver {
    return $this->webdriver ??= $this->getModule('WebDriver');
  }
  public function verificoLaCargaDeLaImagen(string $selectorCss): void {
    $I = $this->getWebDriver();
    $I->seeElement($selectorCss);
    $js = sprintf("
      const img = document.querySelector('%s');
      return img && img.complete && img.naturalWidth > 0;
    ", addslashes($selectorCss));
    $cargo = $I->executeJS($js);
    $this->assertTrue($cargo, "La imagen con selector '{$selectorCss}' no cargó o está rota.");
  }
  public function abjuntoElArchivoAlCampoHTML(string $selector, string $rutaRelativaArchivo): void {
    $cleanPath = ltrim($rutaRelativaArchivo, '/\\');
    $rutaNormalizadaOS = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $cleanPath);
    $raizProyecto = rtrim(codecept_root_dir(), '/\\');
    $rutaLimpia = $raizProyecto . DIRECTORY_SEPARATOR . $rutaNormalizadaOS;
    $rutaCompleta = realpath($rutaLimpia);
    if ($rutaCompleta === false || !file_exists($rutaCompleta)) {
      $this->fail("El archivo no existe en el repositorio (revisa mayúsculas o .gitignore): {$rutaLimpia}");
    }
    $dataDir = $raizProyecto . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'Support' . DIRECTORY_SEPARATOR . 'Data';
    if (!is_dir($dataDir)) mkdir($dataDir, 0775, true);
    $rutaWeb = str_replace('\\', '/', $cleanPath);
    $codeceptionPath = '../../../' . ltrim(preg_replace('#/+#', '/', $rutaWeb), '/');
    $I = $this->getWebDriver();
    $I->attachFile($selector, $codeceptionPath);
  }
  public function cliqueoElCampo(string $selector, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $I->waitForElement($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->waitForElementClickable($selector, $timeout);
    $I->click($selector);
  }
  public function llenoElCampo(string $selector, string $valor, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->waitForElementClickable($selector, $timeout);
    $I->fillField($selector, $valor);
    $I->seeInField($selector, $valor);
  }
  public function seleccionoLaOpcion(string $selector, string|array $opcion, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $I->waitForElement($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->selectOption($selector, $opcion);
  }
  public function abroElModal(string $selectorBotonAbrir, string $selectorModalQueSeDebeAbrir, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $this->cliqueoElCampo($selectorBotonAbrir, $timeout);
    $I->waitForElementVisible($selectorModalQueSeDebeAbrir, $timeout);
  }
  public function cierroElModal(string $selectorBotonCerrar, string $selectorModalContenedor, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $this->cliqueoElCampo($selectorBotonCerrar, $timeout);
    $I->waitForElementNotVisible($selectorModalContenedor, $timeout);
  }
  public function confirmoLaAlertaSweetAlert(int $timeout = 10): void {
    $this->cliqueoElCampo('.swal2-confirm.swal2-styled', $timeout);
    $this->getWebDriver()->waitForElementNotVisible('.swal2-container', $timeout);
  }
  public function canceloLaAlertaSweetAlert(int $timeout = 10): void {
    $this->cliqueoElCampo('.swal2-cancel.swal2-styled', $timeout);
    $this->getWebDriver()->waitForElementNotVisible('.swal2-container', $timeout);
  }
  public function veoElTexto(string $texto, ?string $selector = null, int $timeout = 10): void {
    $I = $this->getWebDriver();

    if ($selector !== null) {
      $I->waitForElementVisible($selector, $timeout);
    }
    $I->waitForText($texto, $timeout, $selector);
  }
  public function verificoBotonDeMostrarContrasena(string $selectorBotonCambio, string $selectorInputQueCambia, string $estadoInicial = 'contrasena'): void {
    $I = $this->getWebDriver();
    $tipo = $estadoInicial == 'contrasena' ? 'text' : 'password';
    $contrario = $estadoInicial == 'contrasena' ? 'password' : 'text';
    $this->cliqueoElCampo($selectorBotonCambio);
    $I->seeElement($selectorInputQueCambia . '[type="' . $tipo . '"]');
    $this->cliqueoElCampo($selectorBotonCambio);
    $I->seeElement($selectorInputQueCambia . '[type="' . $contrario . '"]');
  }
  public function scroleoHastaElElemento(string $selector, int $timeout = 20): void {
    $I = $this->getWebDriver();
    $I->waitForElement($selector, $timeout);
    $tieneScroll = $I->executeJS("
      const el = document.querySelector('{$selector}');
      if (!el) return false;

      let padre = el.parentElement;
      while (padre) {
        const estilo = window.getComputedStyle(padre);
        const puedeScrollear = (estilo.overflowY === 'auto' || estilo.overflowY === 'scroll');
        if (puedeScrollear && padre.scrollHeight > padre.clientHeight) {
            return true; // El modal o contenedor interno tiene scroll
        }
        padre = padre.parentElement;
      }

      // Si ningún contenedor padre scrollea, verificamos la página principal (body/html)
      return document.documentElement.scrollHeight > window.innerHeight;
    ");
    if ($tieneScroll) {
      $I->executeJS("
        document.querySelector('{$selector}')
        .scrollIntoView({ behavior: 'instant', block: 'center' });
      ");
    }
    $I->waitForElementVisible($selector, $timeout);
  }
  public function veoElElemento(string $selector, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $I->waitForElement($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->seeElement($selector);
  }
  public function esperoQueCargueElJS(int $timeout = 15): void {
    $I = $this->getWebDriver();
    $I->waitForJS("
      const domListo = document.readyState === 'complete';
      const jqueryListo = (typeof window.jQuery === 'undefined') || (window.jQuery.active === 0);
      return domListo && jqueryListo;
    ", $timeout);
  }
  public function meRedireccionoA(string $url, $timeout = 15): void {
    $I = $this->getWebDriver();
    $I->amOnPage($url);
    $this->esperoQueCargueElJS($timeout);
    $I->seeInCurrentUrl($url);
  }
  public function inicioSesion(): void {
    $I = $this->getWebDriver();
    $this->meRedireccionoA('/');
    $I->resetCookie('JLACRUZ');
    $I->resetCookie('TEMP');
    $I->setCookie('TEMP', 'true', ['path' => '/']);
    $this->meRedireccionoA('/usuarios/login');
    $this->veoElElemento('form.formularioAjax.login');
    $this->llenoElCampo('input[name="usuario_usuario"]', 'Ander123');
    $this->llenoElCampo('input[name="contrasena1_usuario"]', 'David01*');
    $this->cliqueoElCampo('form.formularioAjax.login button[type="submit"]');
    $this->confirmoLaAlertaSweetAlert(10);
    $I->waitForJS("
      const cedulaSesion = document.querySelector('.cedulaIS');
      return cedulaSesion !== null && cedulaSesion.value !== '';
    ", 30);
    $I->seeCookie('TEMP');
    $I->seeCookie('JLACRUZ');
    $this->esperoQueCargueElJS();
  }
  public function cierroSesion(): void {
    $this->cliqueoElCampo('.dropdownUsuario');
    $this->cliqueoElCampo('.dropdown-menu.dropdown-menu-end .btnCerrarSession');
    $this->confirmoLaAlertaSweetAlert();
    $this->esperoQueCargueElJS();
    $this->veoElElemento('.formularioAjax.login');
    $this->meRedireccionoA('/');
  }
  public function hagoUnaCapturaDePantalla(string $pathCapturaPantalla): void {
    $I = $this->getWebDriver();
    $I->makeScreenshot($pathCapturaPantalla);
  }
  public function obtengoElAtributoDelElemento(string $selector, string $atributo): string {
    $I = $this->getWebDriver();
    return $I->grabAttributeFrom($selector, $atributo);
  }
  public function veoSiTieneLaClaseCss(string $selector, string $clase): bool {
    $clases = $this->obtengoElAtributoDelElemento($selector, 'class');
    $clases = explode(' ', $clases);
    return in_array($clase, $clases);
  }
  public function veoSiLaPropDelElementoEsIgualA(string $selectorElemento, string $propiedad, string $valor): bool {
    $valorPropiedad = $this->obtengoElAtributoDelElemento($selectorElemento, $propiedad);
    return $valorPropiedad == $valor;
  }
  public function seleccionoLaOpcionDelSidebar(string $ultimoTxtHref) {
    $estaActiva = $this->veoSiLaPropDelElementoEsIgualA('a[href="#multiNivelCollapse1"]', 'aria-expanded', 'true');
    if (!$estaActiva) $this->cliqueoElCampo('a[href="#multiNivelCollapse1"]');
    $selector = '.liSidebar a[href$="' . $ultimoTxtHref . '"]';
    if (!$this->elElementoSePuedeVer($selector)) $this->scroleoHastaElElemento($selector);
    $this->cliqueoElCampo($selector);
    $this->esperoQueCargueElJS();
  }
  public function elElementoSePuedeVer(string $selector): bool {
    $I = $this->getWebDriver();
    return (bool) $I->executeJS("
        const el = document.querySelector(arguments[0]);
        if (!el) return false;
        const estilo = window.getComputedStyle(el);
        return estilo.display !== 'none'
            && estilo.visibility !== 'hidden'
            && el.offsetParent !== null;
    ", [$selector]);
  }
  public function obtengoLaPropiedadOAtributo(string $selector, string $propiedadOAtributo) {
    $I = $this->getWebDriver();
    $propiedadesDOM = [

      // Estado y contenido en tiempo real
      'value',
      'checked',
      'selected',
      'selectedIndex',
      'defaultValue',
      'defaultChecked',
      'disabled',
      'readOnly',
      'required',
      'multiple',
      'indeterminate',
      'validity',
      'validationMessage',
      'willValidate',

      // Contenido e hijos
      'innerHTML',
      'outerHTML',
      'innerText',
      'textContent',
      'children',
      'childNodes',
      'firstChild',
      'lastChild',
      'firstElementChild',
      'lastElementChild',
      'parentElement',
      'parentNode',
      'nextElementSibling',
      'previousElementSibling',
      'tagName',
      'nodeName',
      'nodeType',

      // Clases, estilos y metadatos en memoria
      'id',
      'className',
      'classList',
      'style',
      'dataset',
      'attributes',
      'hidden',
      'tabIndex',
      'title',
      'lang',
      'dir',
      'draggable',
      'isContentEditable',

      // Enlaces y recursos resueltos (devuelven la URL absoluta completa)
      'href',
      'src',
      'currentSrc',
      'action',
      'protocol',
      'host',
      'pathname',
      'search',
      'hash',

      // Dimensiones y posición renderizada (solo lectura)
      'offsetWidth',
      'offsetHeight',
      'offsetTop',
      'offsetLeft',
      'offsetParent',
      'clientWidth',
      'clientHeight',
      'clientTop',
      'clientLeft',
      'scrollWidth',
      'scrollHeight',
      'scrollTop',
      'scrollLeft'
    ];
    if (in_array($propiedadOAtributo, $propiedadesDOM)) {
      $elementos = $this->getWebDriver()->_findElements($selector);
      return !empty($elementos) ? $elementos[0]->getDomProperty($propiedadOAtributo) : null;
    } else {
      return $I->grabAttributeFrom($selector, $propiedadOAtributo);
    }
  }
  public function obtengoElValueDeLaOption(string $selectorSelect, string $atributoDeLaOption, int $numeroOpcion = 1) {
    $I = $this->getWebDriver();
    $I->executeJS(
      "return document.querySelector('" . $selectorSelect . " option:nth-child(" . $numeroOpcion . ")') !== null;"
    );
    return $I->executeJS(
      "return document.querySelector('" . $selectorSelect . " option:nth-child(" . $numeroOpcion . ")')." . $atributoDeLaOption . ";"
    );
  }
}
