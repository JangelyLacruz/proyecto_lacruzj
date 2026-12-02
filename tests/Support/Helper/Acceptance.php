<?php

namespace Tests\Support\Helper;

use Codeception\Module\WebDriver;
use Codeception\Util\Locator;
use PDO;
use DateTime;
use InvalidArgumentException;
use Symfony\Component\CssSelector\CssSelectorConverter;

class Acceptance extends \Codeception\Module {
  private ?WebDriver $webdriver = null;
  private ?PDO $conexionPruebas = null;
  private ?PDO $conexionSeguridadPruebas = null;

  // #region [ AUXILIARES ] COMIENZO
  /**
   * Traduce un selector CSS con pseudo-clases (incluyendo :has, :is, :where, :not, :nth-child, etc.) a XPath.
   * Si el selector ya es XPath o no contiene pseudo-clases CSS, devuelve el mismo string sin modificarlo.
   */
  public function traduzcoCssAXpath(string $selector): string {
    $selectorLimpio = trim($selector);
    if ($selectorLimpio === '' || $this->esSelectorXPath($selectorLimpio)) {
      return $selector;
    }
    if (!$this->tienePseudoClasesCss($selectorLimpio)) {
      return $selector;
    }
    return $this->compilarSelectorCssAXpath($selectorLimpio);
  }
  private function compilarPseudoClaseFuncional(string $nombre, string $contenido, array &$marcadores, CssSelectorConverter $converter): string {
    $ramas = $this->dividirPorComasNivelCero($contenido);
    $xpathRamas = [];

    foreach ($ramas as $rama) {
      $rama = trim($rama);
      if ($rama === '') {
        continue;
      }

      if ($nombre === 'has') {
        $prefijo = 'descendant::';
        $subSelector = $rama;
        if (str_starts_with($rama, '>')) {
          $prefijo = 'child::';
          $subSelector = ltrim(substr($rama, 1));
        } elseif (str_starts_with($rama, '+')) {
          $prefijo = 'following-sibling::*[1]/self::';
          $subSelector = ltrim(substr($rama, 1));
        } elseif (str_starts_with($rama, '~')) {
          $prefijo = 'following-sibling::';
          $subSelector = ltrim(substr($rama, 1));
        }

        $subProcesado = $this->procesarPseudoClasesAvanzadas($subSelector, $marcadores, $converter);
        $xpathRamas[] = $converter->toXPath($subProcesado, $prefijo);
      } else {
        $xpathRamas[] = $this->traducirRamaSobreNodoActual($rama, $marcadores, $converter);
      }
    }

    if (empty($xpathRamas)) {
      throw new InvalidArgumentException("La pseudo-clase ':{$nombre}()' está vacía.");
    }

    $expresion = count($xpathRamas) === 1
      ? $xpathRamas[0]
      : '(' . implode(' or ', $xpathRamas) . ')';

    if ($nombre === 'not') {
      return 'not(' . $expresion . ')';
    }

    return '(' . $expresion . ')';
  }
  private function compilarSelectorCssAXpath(string $selectorCss): string {
    $converter = new CssSelectorConverter(true);
    $marcadores = [];
    $cssProcesado = $this->procesarPseudoClasesAvanzadas($selectorCss, $marcadores, $converter);
    $xpath = $converter->toXPath($cssProcesado, '//');

    if (!empty($marcadores)) {
      // Sustituimos iterativamente para resolver también pseudo-clases anidadas (p. ej. :not(:has(...)))
      do {
        $reemplazos = 0;
        $xpath = preg_replace_callback(
          '/@data-xpath-cond\s*=\s*[\'"](__XP_\d+__)[\'"]/',
          function (array $coincidencia) use ($marcadores, &$reemplazos): string {
            $clave = $coincidencia[1];
            if (!isset($marcadores[$clave])) {
              return $coincidencia[0];
            }
            $reemplazos++;
            return $marcadores[$clave];
          },
          $xpath
        ) ?? $xpath;
      } while ($reemplazos > 0);
    }

    return $xpath;
  }
  private function dividirPorComasNivelCero(string $expresion): array {
    $partes = [];
    $buffer = '';
    $longitud = strlen($expresion);
    $comilla = null;
    $profParentesis = 0;
    $profCorchetes = 0;

    for ($i = 0; $i < $longitud; $i++) {
      $char = $expresion[$i];

      if ($char === '\\' && $i + 1 < $longitud) {
        $buffer .= $char . $expresion[$i + 1];
        $i++;
        continue;
      }

      if ($comilla !== null) {
        $buffer .= $char;
        if ($char === $comilla) {
          $comilla = null;
        }
        continue;
      }

      if ($char === '"' || $char === "'") {
        $comilla = $char;
        $buffer .= $char;
        continue;
      }

      if ($char === '(') {
        $profParentesis++;
      } elseif ($char === ')' && $profParentesis > 0) {
        $profParentesis--;
      } elseif ($char === '[') {
        $profCorchetes++;
      } elseif ($char === ']' && $profCorchetes > 0) {
        $profCorchetes--;
      } elseif ($char === ',' && $profParentesis === 0 && $profCorchetes === 0) {
        $partes[] = $buffer;
        $buffer = '';
        continue;
      }

      $buffer .= $char;
    }

    $partes[] = $buffer;
    return $partes;
  }
  private function dividirPorCombinadoresNivelCero(string $selector): array {
    $segmentos = [];
    $combinadores = [];
    $buffer = '';
    $longitud = strlen($selector);
    $comilla = null;
    $profParentesis = 0;
    $profCorchetes = 0;

    for ($i = 0; $i < $longitud; $i++) {
      $char = $selector[$i];

      if ($char === '\\' && $i + 1 < $longitud) {
        $buffer .= $char . $selector[$i + 1];
        $i++;
        continue;
      }

      if ($comilla !== null) {
        $buffer .= $char;
        if ($char === $comilla) {
          $comilla = null;
        }
        continue;
      }

      if ($char === '"' || $char === "'") {
        $comilla = $char;
        $buffer .= $char;
        continue;
      }

      if ($char === '(') {
        $profParentesis++;
        $buffer .= $char;
        continue;
      }
      if ($char === ')' && $profParentesis > 0) {
        $profParentesis--;
        $buffer .= $char;
        continue;
      }
      if ($char === '[') {
        $profCorchetes++;
        $buffer .= $char;
        continue;
      }
      if ($char === ']' && $profCorchetes > 0) {
        $profCorchetes--;
        $buffer .= $char;
        continue;
      }

      if ($profParentesis === 0 && $profCorchetes === 0) {
        if ($char === '>' || $char === '+' || $char === '~') {
          if (trim($buffer) !== '') {
            $segmentos[] = trim($buffer);
            $combinadores[] = $char;
            $buffer = '';
          }
          continue;
        }

        if (ctype_space($char)) {
          while ($i + 1 < $longitud && ctype_space($selector[$i + 1])) {
            $i++;
          }
          // Si el siguiente carácter no es otro combinador explícito (>, +, ~) ni fin, el espacio es combinador descendiente
          $siguiente = $i + 1 < $longitud ? $selector[$i + 1] : '';
          if (trim($buffer) !== '' && $siguiente !== '' && !in_array($siguiente, ['>', '+', '~'], true)) {
            $segmentos[] = trim($buffer);
            $combinadores[] = ' ';
            $buffer = '';
          }
          continue;
        }
      }

      $buffer .= $char;
    }

    if (trim($buffer) !== '') {
      $segmentos[] = trim($buffer);
    }

    return ['segmentos' => $segmentos, 'combinadores' => $combinadores];
  }
  private function escaparParaJS(string $valor): string {
    return addslashes($valor);
  }
  private function esSelectorXPath(string $selector): bool {
    $limpio = ltrim($selector);
    if ($limpio === '') {
      return false;
    }
    if (
      str_starts_with($limpio, '//')
      || str_starts_with($limpio, '(//')
      || str_starts_with($limpio, './/')
      || str_starts_with($limpio, '/')
    ) {
      return Locator::isXPath($limpio);
    }
    return false;
  }
  private function jsFuncionResolverElemento(): string {
    return "
      const __resolverElemento = (sel) => {
        if (!sel) return null;
        if (sel.startsWith('//') || sel.startsWith('(//') || sel.startsWith('.//') || sel.startsWith('/')) {
          return document.evaluate(sel, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue;
        }
        return document.querySelector(sel);
      };
    ";
  }
  private function procesarPseudoClasesAvanzadas(string $css, array &$marcadores, CssSelectorConverter $converter): string {
    $resultado = '';
    $longitud = strlen($css);
    $comilla = null;

    for ($i = 0; $i < $longitud; $i++) {
      $char = $css[$i];

      if ($char === '\\' && $i + 1 < $longitud) {
        $resultado .= $char . $css[$i + 1];
        $i++;
        continue;
      }

      if ($comilla !== null) {
        $resultado .= $char;
        if ($char === $comilla) {
          $comilla = null;
        }
        continue;
      }

      if ($char === '"' || $char === "'") {
        $comilla = $char;
        $resultado .= $char;
        continue;
      }

      if ($char === ':') {
        // Ignoramos pseudo-elementos ::
        if ($i + 1 < $longitud && $css[$i + 1] === ':') {
          $resultado .= '::';
          $i++;
          continue;
        }

        if (preg_match('/^:(has|is|where|not)\(/i', substr($css, $i), $coincidencia)) {
          $nombrePseudo = strtolower($coincidencia[1]);
          $inicioArgs = $i + strlen($coincidencia[0]);
          $profundidad = 1;
          $comillaInterna = null;
          $j = $inicioArgs;

          for (; $j < $longitud && $profundidad > 0; $j++) {
            $cInt = $css[$j];
            if ($cInt === '\\' && $j + 1 < $longitud) {
              $j++;
              continue;
            }
            if ($comillaInterna !== null) {
              if ($cInt === $comillaInterna) {
                $comillaInterna = null;
              }
              continue;
            }
            if ($cInt === '"' || $cInt === "'") {
              $comillaInterna = $cInt;
              continue;
            }
            if ($cInt === '(') {
              $profundidad++;
            } elseif ($cInt === ')') {
              $profundidad--;
              if ($profundidad === 0) {
                break;
              }
            }
          }

          if ($profundidad !== 0) {
            throw new InvalidArgumentException("Selector CSS malformado: paréntesis sin cerrar en '{$css}'.");
          }

          $contenidoInterno = substr($css, $inicioArgs, $j - $inicioArgs);
          $condicionXpath = $this->compilarPseudoClaseFuncional($nombrePseudo, $contenidoInterno, $marcadores, $converter);
          $clave = '__XP_' . count($marcadores) . '__';
          $marcadores[$clave] = $condicionXpath;

          $resultado .= '[data-xpath-cond="' . $clave . '"]';
          $i = $j;
          continue;
        }
      }

      $resultado .= $char;
    }

    return $resultado;
  }
  private function tienePseudoClasesCss(string $selector): bool {
    $longitud = strlen($selector);
    $comilla = null;

    for ($i = 0; $i < $longitud; $i++) {
      $char = $selector[$i];

      if ($char === '\\' && $i + 1 < $longitud) {
        $i++;
        continue;
      }

      if ($comilla !== null) {
        if ($char === $comilla) {
          $comilla = null;
        }
        continue;
      }

      if ($char === '"' || $char === "'") {
        $comilla = $char;
        continue;
      }

      if ($char === ':') {
        return true;
      }
    }

    return false;
  }
  private function traducirRamaSobreNodoActual(string $rama, array &$marcadores, CssSelectorConverter $converter): string {
    $dividido = $this->dividirPorCombinadoresNivelCero($rama);
    $segmentos = $dividido['segmentos'];
    $combinadores = $dividido['combinadores'];

    if (count($segmentos) <= 1) {
      $ramaProcesada = $this->procesarPseudoClasesAvanzadas($rama, $marcadores, $converter);
      return $converter->toXPath($ramaProcesada, 'self::');
    }

    // Construimos la condición de izquierda a derecha sobre ejes inversos (parent::, ancestor::, preceding-sibling::)
    $condicionAcumulada = '';
    for ($idx = 0; $idx < count($segmentos) - 1; $idx++) {
      $segProcesado = $this->procesarPseudoClasesAvanzadas($segmentos[$idx], $marcadores, $converter);
      $comb = $combinadores[$idx];
      $eje = match ($comb) {
        '>' => 'parent::',
        ' ' => 'ancestor::',
        '+' => 'preceding-sibling::*[1]/self::',
        '~' => 'preceding-sibling::',
        default => 'ancestor::',
      };
      $xpathSegmento = $converter->toXPath($segProcesado, $eje);
      if ($condicionAcumulada !== '') {
        $xpathSegmento .= '[' . $condicionAcumulada . ']';
      }
      $condicionAcumulada = $xpathSegmento;
    }

    $ultimoProcesado = $this->procesarPseudoClasesAvanzadas($segmentos[count($segmentos) - 1], $marcadores, $converter);
    $xpathUltimo = $converter->toXPath($ultimoProcesado, 'self::');
    return $xpathUltimo . '[' . $condicionAcumulada . ']';
  }
  private function esperarBotonAlertaSweetAlert(int|float $timeoutSegundos): bool {
    $I = $this->getWebDriver();
    $limite = microtime(true) + $timeoutSegundos;

    do {
      try {
        $estado = $I->executeJS("
          const btn = document.querySelector('.swal2-container .swal2-confirm.swal2-styled');
          const popup = document.querySelector('.swal2-popup');
          const popupVisible = popup && window.getComputedStyle(popup).display !== 'none';
          if (!btn) {
            return { encontrado: false, popupSinConfirm: Boolean(popupVisible) };
          }
          const estilo = window.getComputedStyle(btn);
          if (estilo.display === 'none') {
            return { encontrado: false, popupSinConfirm: Boolean(popupVisible) };
          }
          const rect = btn.getBoundingClientRect();
          const visible = estilo.visibility !== 'hidden'
            && parseFloat(estilo.opacity || '1') > 0
            && rect.width > 0
            && rect.height > 0;
          return { encontrado: visible, popupSinConfirm: false };
        ");

        if (!empty($estado['encontrado'])) {
          return true;
        }
        // Si el popup ya es visible pero no tiene botón confirmar (ej. alerta con timer), no seguimos esperando
        if (!empty($estado['popupSinConfirm'])) {
          return false;
        }
      } catch (\Throwable $e) {
        // Ignoramos errores transitorios si el DOM está navegando o recargándose
      }

      if (microtime(true) >= $limite) {
        break;
      }
      usleep(100000);
    } while (true);

    return false;
  }
  private function getWebDriver(): WebDriver {
    return $this->webdriver ??= $this->getModule('WebDriver');
  }
  private function instalarMonitorFetchLocal(): void {
    $I = $this->getWebDriver();
    $I->executeJS("
      if (window.__monitorFetchLocalInstalado) return;
      window.__monitorFetchLocalInstalado = true;
      window.__fetchLocalesActivos = 0;
      const fetchOriginal = window.fetch.bind(window);
      window.fetch = function(recurso, opciones) {
        let esLocal = false;
        try {
          const urlRaw = (typeof recurso === 'string') ? recurso : (recurso && recurso.url ? recurso.url : '');
          const urlObj = new URL(urlRaw, window.location.href);
          esLocal = (urlObj.origin === window.location.origin);
        } catch (e) {
          esLocal = true;
        }
        if (esLocal) window.__fetchLocalesActivos++;
        return fetchOriginal(recurso, opciones).finally(() => {
          if (esLocal) window.__fetchLocalesActivos = Math.max(0, window.__fetchLocalesActivos - 1);
        });
      };
    ");
  }
  // #endregion [ AUXILIARES ] FIN

  // #region [ MANIPULACIÓN HTML ] COMIENZO
  public function abjuntoElArchivoAlCampoHTML(string $selector, string $rutaRelativaArchivo): void {
    $selector = $this->traduzcoCssAXpath($selector);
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
    $I->waitForElement($selector, 10);
    $I->attachFile($selector, $codeceptionPath);
  }
  public function abroElModal(string $selectorBotonAbrir, string $selectorModalQueSeDebeAbrir, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selectorModalQueSeDebeAbrir = $this->traduzcoCssAXpath($selectorModalQueSeDebeAbrir);
    $this->cliqueoElCampo($selectorBotonAbrir, $timeout);
    $I->waitForElementVisible($selectorModalQueSeDebeAbrir, $timeout);
    $this->esperoQueCargueElJS($timeout);
  }
  public function abroElModalDeEditarDelRegistro(string $textoBuscar, string $selectorTabla = '.tabla-ajax', string $selectorModal = '.modalActualizar', int $timeout = 15): void {
    $this->buscoEnDataTable($textoBuscar, $selectorTabla, $timeout);
    $selectorBoton = $selectorTabla . ' tbody tr .botonEditar';
    $this->abroElModal($selectorBoton, $selectorModal, $timeout);
  }
  public function buscoEnDataTable(string $textoBusqueda, string $selectorTabla = '.tabla-ajax', int $timeout = 15): void {
    $selectorTablaNormalizado = $this->traduzcoCssAXpath($selectorTabla);
    $this->esperoQueCargueElDataTable($selectorTablaNormalizado, $timeout);
    $I = $this->getWebDriver();
    $I->executeJS($this->jsFuncionResolverElemento() . "
      const tabla = __resolverElemento(arguments[0]);
      if (!tabla) throw new Error('No se encontró la tabla DataTable: ' + arguments[0]);
      const dt = window.jQuery(tabla).DataTable();
      dt.search(arguments[1]).draw();
    ", [$selectorTablaNormalizado, $textoBusqueda]);
    $this->esperoQueCargueElJS($timeout);
    $selectorTbody = $this->esSelectorXPath($selectorTablaNormalizado)
      ? rtrim($selectorTablaNormalizado, '/') . '//tbody'
      : $this->traduzcoCssAXpath($selectorTabla . ' tbody');
    $I->waitForText($textoBusqueda, $timeout, $selectorTbody);
  }
  public function cambioDePestana(string $selectorBotonTab, string $selectorPanelTab, int $timeout = 15): void {
    $selectorPanelTab = $this->traduzcoCssAXpath($selectorPanelTab);
    $this->cliqueoElCampo($selectorBotonTab, $timeout);
    $I = $this->getWebDriver();
    $I->waitForJS($this->jsFuncionResolverElemento() . sprintf("
      const panel = __resolverElemento('%s');
      return panel !== null && panel.classList.contains('active') && panel.classList.contains('show');
    ", $this->escaparParaJS($selectorPanelTab)), $timeout);
    $this->veoElElemento($selectorPanelTab, $timeout);
  }
  public function canceloLaAlertaSweetAlert(int $timeout = 10): void {
    $this->cliqueoElCampo('.swal2-cancel.swal2-styled', $timeout);
    $this->getWebDriver()->waitForElementNotVisible('.swal2-container', $timeout);
  }
  public function cierroElModal(string $selectorBotonCerrar, string $selectorModalContenedor, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selectorModalContenedor = $this->traduzcoCssAXpath($selectorModalContenedor);
    $this->cliqueoElCampo($selectorBotonCerrar, $timeout);
    $I->waitForElementNotVisible($selectorModalContenedor, $timeout);
  }
  public function cliqueoElCampo(string $selector, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->waitForElementClickable($selector, $timeout);
    $I->click($selector);
  }
  public function confirmoLaAlertaSweetAlert(int $timeout = 10, bool $cerrarEncadenadas = true): void {
    $I = $this->getWebDriver();
    $selectorConfirmar = '.swal2-container .swal2-confirm.swal2-styled';
    $esperaActual = $timeout;
    $iteracion = 0;

    while ($this->esperarBotonAlertaSweetAlert($esperaActual)) {
      $urlAntes = (string) $I->executeJS("return window.location.href || '';");
      $this->instalarMonitorFetchLocal();
      $I->executeJS("
        const popup = document.querySelector('.swal2-popup');
        if (popup) popup.dataset.qaConfirmado = '1';
      ");
      $this->cliqueoElCampo($selectorConfirmar, $timeout);

      $I->waitForJS("
        const popup = document.querySelector('.swal2-popup');
        if (!popup) return true;
        const estilo = window.getComputedStyle(popup);
        const oculto = estilo.display === 'none' || estilo.visibility === 'hidden' || popup.offsetParent === null;
        if (oculto) return true;
        return popup.dataset.qaConfirmado !== '1';
      ", $timeout);

      $this->esperoQueCargueElJS($timeout);
      if (!$cerrarEncadenadas) break;

      $iteracion++;
      $urlDespues = (string) $I->executeJS("return window.location.href || '';");
      if ($urlDespues !== $urlAntes) $esperaActual = 0.3;
      else $esperaActual = ($iteracion === 1) ? 2.0 : 0.4;
    }
  }
  public function eliminoRegistroDeLaFila(string $textoBuscar, string $selectorTabla = '.tabla-ajax', ?string $tituloEsperado = null, int $timeout = 15): void {
    $this->buscoEnDataTable($textoBuscar, $selectorTabla, $timeout);
    $selectorBoton = $selectorTabla . ' tbody tr .botonEliminar';
    $this->envioFormularioYConfirmo($selectorBoton, $tituloEsperado, $timeout);
    $this->esperoQueCargueElDataTable($selectorTabla, $timeout);
  }
  public function envioFormularioYConfirmo(string $selectorBotonSubmit, ?string $tituloEsperado = null, int $timeout = 20): void {
    $this->cliqueoElCampo($selectorBotonSubmit, $timeout);
    $this->confirmoLaAlertaSweetAlert($timeout, false);
    $this->esperoLaAlertaSweetAlert($tituloEsperado, null, $timeout);
    $this->esperoQueCargueElJS($timeout);
  }
  public function esperoLaAlertaSweetAlert(?string $tituloEsperado = null, ?string $textoEsperado = null, int $timeout = 15): void {
    $I = $this->getWebDriver();
    $I->waitForElementVisible('.swal2-popup', $timeout);
    if ($tituloEsperado !== null && $tituloEsperado !== '') {
      $I->waitForText($tituloEsperado, $timeout, '.swal2-container .swal2-title');
    }
    if ($textoEsperado !== null && $textoEsperado !== '') {
      $I->waitForText($textoEsperado, $timeout, '.swal2-container .swal2-html-container');
    }
    $this->confirmoLaAlertaSweetAlert($timeout, false);
  }
  public function esperoLasOpcionesDelSelect(string $selectorSelect, int $timeout = 20): void {
    $I = $this->getWebDriver();
    $selectorSelect = $this->traduzcoCssAXpath($selectorSelect);
    $I->waitForElement($selectorSelect, $timeout);
    $I->waitForJS($this->jsFuncionResolverElemento() . sprintf("
      const sel = __resolverElemento('%s');
      return sel !== null && sel !== undefined && sel.options.length >= 1;
    ", $this->escaparParaJS($selectorSelect)), $timeout);
  }
  public function esperoQueCargueElDataTable(string $selectorTabla = '.tabla-ajax', int $timeout = 20): void {
    $I = $this->getWebDriver();
    $selectorTabla = $this->traduzcoCssAXpath($selectorTabla);
    $I->waitForElement($selectorTabla, $timeout);
    $I->waitForJS($this->jsFuncionResolverElemento() . sprintf("
      if (typeof window.jQuery === 'undefined' || !window.jQuery.fn || !window.jQuery.fn.DataTable) return false;
      const tabla = __resolverElemento('%s');
      if (!tabla || !window.jQuery.fn.DataTable.isDataTable(tabla)) return false;
      const jqTabla = window.jQuery(tabla);
      const dt = jqTabla.DataTable();
      const wrapper = window.jQuery(dt.table().container());
      const procesando = wrapper.find('.dataTables_processing').is(':visible');
      const tieneCuerpo = jqTabla.find('tbody tr').length > 0;
      return !procesando && tieneCuerpo && window.jQuery.active === 0;
    ", $this->escaparParaJS($selectorTabla)), $timeout);
  }
  public function esperoQueCargueElJS(int $timeout = 15): void {
    $I = $this->getWebDriver();
    $I->waitForJS("
      const domListo = document.readyState === 'complete';
      const jqueryListo = (typeof window.jQuery === 'undefined') || (window.jQuery.active === 0);
      const fetchLocalListo = !window.__fetchLocalesActivos || window.__fetchLocalesActivos === 0;
      const spinner = document.querySelector('#spinnerCarga');
      const spinnerOculto = !spinner
        || spinner.classList.contains('d-none')
        || window.getComputedStyle(spinner).display === 'none';
      return domListo && jqueryListo && fetchLocalListo && spinnerOculto;
    ", $timeout);
  }
  public function esperoQueElElementoNoEsteVisible(string $selector, int $timeout = 10) {
    $I = $this->getWebDriver();
    $I->waitForElementNotVisible($selector, $timeout);
  }
  public function esperoValidacionCampo(string $selector, string $claseEsperada = 'validado', int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForJS($this->jsFuncionResolverElemento() . sprintf("
      const campo = __resolverElemento('%s');
      const jqueryListo = (typeof window.jQuery === 'undefined') || (window.jQuery.active === 0);
      return campo !== null && jqueryListo && campo.classList.contains('%s');
    ", $this->escaparParaJS($selector), $this->escaparParaJS($claseEsperada)), $timeout);
  }
  public function llenoElCampo(string $selector, string $valor, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->waitForElementClickable($selector, $timeout);
    $I->fillField($selector, $valor);
    $I->seeInField($selector, $valor);
  }
  public function llenoElCampoDeTipoDinero(string $selector, string $valor, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->waitForElementClickable($selector, $timeout);
    $I->executeJS($this->jsFuncionResolverElemento() . "
      const el = __resolverElemento(arguments[0]);
      if (!el) throw new Error('No se encontró el campo dinero: ' + arguments[0]);
      el.value = arguments[1];
      el.dispatchEvent(new Event('input', { bubbles: true }));
      el.dispatchEvent(new Event('change', { bubbles: true }));
    ", [$selector, $valor]);
    $valorActual = (string) $I->grabValueFrom($selector);
    $this->assertNotSame('', trim($valorActual), "El campo monetario '{$selector}' quedó vacío.");
  }
  public function marcoODesmarcoElCheckbox(string $selector, bool $estadoDeseado, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $estadoActual = (bool) $I->executeJS($this->jsFuncionResolverElemento() . "
      const el = __resolverElemento(arguments[0]);
      return Boolean(el && el.checked);
    ", [$selector]);
    if ($estadoActual !== $estadoDeseado) {
      $I->click($selector);
      $nuevoEstado = (bool) $I->executeJS($this->jsFuncionResolverElemento() . "
        const el = __resolverElemento(arguments[0]);
        return Boolean(el && el.checked);
      ", [$selector]);
      $this->assertSame($estadoDeseado, $nuevoEstado, "No cambió el estado del checkbox '{$selector}'.");
    }
  }
  public function tomoLaPropOAtrDelElemento(string $selector, string $propiedadOAtributo) {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $propiedadesDOM = [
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
      'href',
      'src',
      'currentSrc',
      'action',
      'protocol',
      'host',
      'pathname',
      'search',
      'hash',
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
      $elementos = $I->_findElements($selector);
      return !empty($elementos) ? $elementos[0]->getDomProperty($propiedadOAtributo) : null;
    } else {
      return $I->grabAttributeFrom($selector, $propiedadOAtributo);
    }
  }
  public function scroleoHastaElElemento(string $selector, int $timeout = 20): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $tieneScroll = $I->executeJS($this->jsFuncionResolverElemento() . "
      const el = __resolverElemento(arguments[0]);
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
    ", [$selector]);
    if ($tieneScroll) {
      $I->executeJS($this->jsFuncionResolverElemento() . "
        const el = __resolverElemento(arguments[0]);
        if (el) el.scrollIntoView({ behavior: 'instant', block: 'center' });
      ", [$selector]);
    }
    $I->waitForElementVisible($selector, $timeout);
  }
  public function seleccionoLaOpcion(string $selector, string|array $opcion, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $this->scroleoHastaElElemento($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $this->esperoLasOpcionesDelSelect($selector, $timeout);
    $I->selectOption($selector, $opcion);
  }
  public function seleccionoLaOpcionDelSidebar(string $ultimoTxtHref): void {
    $I = $this->getWebDriver();
    $this->esperoQueCargueElJS();
    $selector = '.liSidebar a[href$="' . $ultimoTxtHref . '"]';
    $I->waitForElement($selector, 15);

    // Si el sidebar está oculto en pantallas medianas/pequeñas, lo desplegamos
    $sidebarVisible = (bool) $I->executeJS("
      const sb = document.querySelector('.sidebar');
      if (!sb) return false;
      const estilo = window.getComputedStyle(sb);
      const rect = sb.getBoundingClientRect();
      return estilo.display !== 'none' && estilo.visibility !== 'hidden' && rect.width > 0 && rect.right > 0;
    ");
    if (!$sidebarVisible && $this->veoSiElElementoSePuedeVer('.sidebarToggle')) {
      $this->cliqueoElCampo('.sidebarToggle');
    }

    // Solo abrimos el menú colapsable de Configuraciones si el enlace vive dentro de #multiNivelCollapse1
    $estaEnCollapse = (bool) $I->executeJS("
      const el = document.querySelector(arguments[0]);
      return Boolean(el && el.closest('#multiNivelCollapse1'));
    ", [$selector]);

    if ($estaEnCollapse) {
      $estaActiva = $this->veoSiLaPropDelElementoEsIgualA('a[href="#multiNivelCollapse1"]', 'aria-expanded', 'true');
      if (!$estaActiva) {
        $this->cliqueoElCampo('a[href="#multiNivelCollapse1"]');
        $I->waitForJS("
          const col = document.querySelector('#multiNivelCollapse1');
          return Boolean(col && col.classList.contains('show'));
        ", 10);
      }
    }

    if (!$this->veoSiElElementoSePuedeVer($selector)) {
      $this->scroleoHastaElElemento($selector);
    }
    $this->cliqueoElCampo($selector);
    $rutaEsperada = '/' . ltrim($ultimoTxtHref, '/');
    $I->waitForJS(sprintf("
      return window.location.pathname.includes('%s') && document.readyState === 'complete';
    ", $this->escaparParaJS($rutaEsperada)), 20);
    $this->esperoQueCargueElJS();
  }
  public function seleccionoLaOpcionDinamica(string $selectorSelect, int $indice = 1, int $timeout = 20): string {
    $selectorSelect = $this->traduzcoCssAXpath($selectorSelect);
    $this->esperoLasOpcionesDelSelect($selectorSelect, $timeout);
    $I = $this->getWebDriver();
    $valor = (string) $I->executeJS($this->jsFuncionResolverElemento() . sprintf("
      const sel = __resolverElemento('%s');
      const opt = sel && sel.options[%d];
      return opt ? opt.value : '';
    ", $this->escaparParaJS($selectorSelect), $indice));
    $this->assertNotSame('', $valor, "El select '{$selectorSelect}' no tiene una opción válida en el índice {$indice}.");
    $this->seleccionoLaOpcion($selectorSelect, ['value' => $valor], $timeout);
    return $valor;
  }
  public function simuloGeolocalizacionEnNavegador(float $latitud = 10.0666, float $longitud = -69.3175): void {
    $I = $this->getWebDriver();
    $I->executeJS("
      const lat = arguments[0];
      const lng = arguments[1];
      if (navigator.permissions && navigator.permissions.query) {
        const originalQuery = navigator.permissions.query.bind(navigator.permissions);
        navigator.permissions.query = (desc) => {
          if (desc && desc.name === 'geolocation') {
            return Promise.resolve({ state: 'granted', onchange: null });
          }
          return originalQuery(desc);
        };
      }
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition = (success) => {
          success({
            coords: {
              latitude: lat,
              longitude: lng,
              accuracy: 10
            },
            timestamp: Date.now()
          });
        };
      }
    ", [$latitud, $longitud]);
  }

  public function veoElElemento(string $selector, int $timeout = 10): void {
    $I = $this->getWebDriver();
    $selector = $this->traduzcoCssAXpath($selector);
    $I->waitForElement($selector, $timeout);
    $I->waitForElementVisible($selector, $timeout);
    $I->seeElement($selector);
  }
  public function veoElTexto(string $texto, ?string $selector = null, int $timeout = 10): void {
    $I = $this->getWebDriver();
    if ($selector !== null) {
      $selector = $this->traduzcoCssAXpath($selector);
      $I->waitForElementVisible($selector, $timeout);
    }
    $I->waitForText($texto, $timeout, $selector);
  }
  public function veoSiTieneLaClaseCss(string $selector, string $clase): bool {
    $clases = $this->tomoLaPropOAtrDelElemento($selector, 'class');
    $clases = explode(' ', $clases);
    return in_array($clase, $clases);
  }
  public function veoSiLaPropDelElementoEsIgualA(string $selectorElemento, string $propiedad, string $valor): bool {
    $valorPropiedad = $this->tomoLaPropOAtrDelElemento($selectorElemento, $propiedad);
    return $valorPropiedad == $valor;
  }
  public function veoSiElElementoSePuedeVer(string $selector): bool {
    $I = $this->getWebDriver();
    return (bool) $I->executeJS($this->jsFuncionResolverElemento() . "
        const el = __resolverElemento(arguments[0]);
        if (!el) return false;
        const estilo = window.getComputedStyle(el);
        return estilo.display !== 'none'
            && estilo.visibility !== 'hidden'
            && el.offsetParent !== null;
    ", [$selector]);
  }
  public function verificoElBotonDeMostrarContrasena(string $selectorBotonCambio, string $selectorInputQueCambia, string $estadoInicial = 'contrasena'): void {
    $I = $this->getWebDriver();
    $tipo = $estadoInicial == 'contrasena' ? 'text' : 'password';
    $contrario = $estadoInicial == 'contrasena' ? 'password' : 'text';
    $selectorTipo = $this->esSelectorXPath($selectorInputQueCambia)
      ? rtrim($selectorInputQueCambia, '/') . '[@type="' . $tipo . '"]'
      : $this->traduzcoCssAXpath($selectorInputQueCambia . '[type="' . $tipo . '"]');
    $selectorContrario = $this->esSelectorXPath($selectorInputQueCambia)
      ? rtrim($selectorInputQueCambia, '/') . '[@type="' . $contrario . '"]'
      : $this->traduzcoCssAXpath($selectorInputQueCambia . '[type="' . $contrario . '"]');
    $this->cliqueoElCampo($selectorBotonCambio);
    $I->seeElement($selectorTipo);
    $this->cliqueoElCampo($selectorBotonCambio);
    $I->seeElement($selectorContrario);
  }
  public function verificoElementosEnElDOM(array $selectores): void {
    $I = $this->getWebDriver();
    foreach ($selectores as $selector) {
      $I->seeElementInDOM($this->traduzcoCssAXpath($selector));
    }
  }
  // #endregion [ MANIPULACIÓN HTML ] FIN

  // #region [ NAVEGACIÓN URL Y SIDEBAR ] COMIENZO
  public function activoModoPruebasConCookieTemp(): void {
    $_ENV['MODO_TESTEO'] = true;
    $_COOKIE['TEMP'] = 'true';
    $I = $this->getWebDriver();
    $urlActual = (string) $I->executeJS("return window.location.href || '';");
    if ($urlActual === '' || $urlActual === 'about:blank' || str_starts_with($urlActual, 'data:')) {
      $this->meRedireccionoA('/');
    }
    $I->resetCookie('TEMP');
    $I->setCookie('TEMP', 'true', ['path' => '/']);
    $I->seeCookie('TEMP');
  }
  private function cargarVariablesSesionDePruebas(): void {
    $_ENV['MODO_TESTEO'] = true;
    $_COOKIE['TEMP'] = 'true';
    $ahora = new DateTime();
    $ahora->modify('+5 minutes'); // Al ahora le sumamos 5 minutos de validez de la sesión
    $_SESSION['cedula'] = 'V30485684';
    $_SESSION['nombre'] = 'Anderson';
    $_SESSION['apellido'] = 'Freitez';
    $_SESSION['usuario'] = 'Ander123';
    $_SESSION['rol'] = 1;
    $_SESSION['nombreRol'] = 'Super Administrador';
    $_SESSION['foto'] = '';
    $_SESSION['ultimo_inicio_sesion'] = $ahora->format('Y-m-d H:i:s');
  }
  public function cierroSesion(): void {
    $I = $this->getWebDriver();
    $sesion = $I->grabCookie('JLACRUZ');
    $cedulaSesion = $I->executeJS("
      const cedulaSesion = document.querySelector('.cedulaIS');
      if(cedulaSesion !== null && cedulaSesion.value !== '') return cedulaSesion;
      else return false;
    ");
    $estamosDentro = $this->veoSiElElementoSePuedeVer('.sidebarToggle');
    if (!empty($sesion) && $estamosDentro && $cedulaSesion != false) {
      $this->cliqueoElCampo('.dropdownUsuario');
      $this->cliqueoElCampo('.dropdown-menu.dropdown-menu-end .btnCerrarSession');
      $this->confirmoLaAlertaSweetAlert();
      $this->esperoQueCargueElJS();
      $this->veoElElemento('.formularioAjax.login');
      $this->meRedireccionoA('/');
    }
  }
  public function inicioSesion(): void {
    $_ENV['MODO_TESTEO'] = true;
    $_COOKIE['TEMP'] = 'true';

    $I = $this->getWebDriver();
    $sesion = $I->grabCookie('JLACRUZ');
    $cedulaSesion = $I->executeJS("
      const cedulaSesion = document.querySelector('.cedulaIS');
      if(cedulaSesion !== null && cedulaSesion.value !== '') return cedulaSesion;
      else return false;
    ");
    $estamosDentro = $this->veoSiElElementoSePuedeVer('.sidebarToggle');
    if (!empty($sesion) && $estamosDentro && $cedulaSesion != false) {
      if (empty($I->grabCookie('TEMP'))) {
        $this->activoModoPruebasConCookieTemp();
      }
      $this->cargarVariablesSesionDePruebas();
      return;
    }

    $this->meRedireccionoA('/');
    $I->resetCookie('JLACRUZ');
    $this->activoModoPruebasConCookieTemp();
    $this->meRedireccionoA('/usuarios/login');
    $this->veoElElemento('form.formularioAjax.login');
    $this->llenoElCampo('input[name="usuario_usuario"]', 'Ander123');
    $this->llenoElCampo('input[name="contrasena1_usuario"]', 'David01*');
    $this->cliqueoElCampo('form.formularioAjax.login button[type="submit"]');
    $this->confirmoLaAlertaSweetAlert();
    $I->waitForJS("
      const cedulaSesion = document.querySelector('.cedulaIS');
      return cedulaSesion !== null && cedulaSesion.value !== '';
    ", 30);
    $I->seeCookie('TEMP');
    $I->seeCookie('JLACRUZ');

    $this->cargarVariablesSesionDePruebas();
    $this->esperoQueCargueElJS();
    $I->setCookie('TEMP', 'true', ['path' => '/']);
  }
  public function meRedireccionoA(string $url, int $timeout = 15): void {
    $I = $this->getWebDriver();
    $I->amOnPage($url);
    $this->esperoQueCargueElJS($timeout);
    $I->seeInCurrentUrl($url);
  }
  public function navegoAlModulo(string $ruta, ?string $selectorTabla = '.tabla-ajax', int $timeout = 20): void {
    $I = $this->getWebDriver();
    $urlActual = $I->grabFromCurrentUrl();
    if (str_contains($urlActual, $ruta)) return;
    $this->seleccionoLaOpcionDelSidebar($ruta);
    $I->seeInCurrentUrl($ruta);
    $this->esperoQueCargueElJS($timeout);
    if ($selectorTabla !== null && $selectorTabla !== '') {
      $this->esperoQueCargueElDataTable($selectorTabla, $timeout);
    }
  }
  public function recargoLaPagina() {
    $I = $this->getWebDriver();
    $I->reloadPage();
  }
  // #endregion [ NAVEGACIÓN URL Y SIDEBAR ] FIN

  // #region [ CARGA DE RECURSOS (HTML, PHP, CSS, JS...) ] COMIENZO
  public function verificoLaCargaDelRecurso(string $rutaRelativa, int $timeout = 15): void {
    $rutaLimpia = ltrim(str_replace('\\', '/', $rutaRelativa), '/');
    $rutaNormalizadaOS = str_replace('/', DIRECTORY_SEPARATOR, $rutaLimpia);
    $raizProyecto = rtrim(codecept_root_dir(), '/\\');
    $rutaFisica = $raizProyecto . DIRECTORY_SEPARATOR . $rutaNormalizadaOS;
    $rutaReal = realpath($rutaFisica);

    if ($rutaReal === false || !is_file($rutaReal)) {
      $this->fail("El recurso no existe en la estructura del proyecto: {$rutaLimpia}");
    }

    $extension = strtolower(pathinfo($rutaLimpia, PATHINFO_EXTENSION));
    $I = $this->getWebDriver();
    $this->esperoQueCargueElJS($timeout);

    // Las vistas PHP se incluyen a través del frontController y no se solicitan de forma directa por URL.
    if ($extension === 'php' && str_starts_with($rutaLimpia, 'src/vistas/')) {
      $urlVerificar = $I->executeJS("return window.location.href;");
      $estadoVista = $I->executeJS("
        const textoBody = document.body ? document.body.innerText : '';
        const tieneErrorPhp = /Fatal error|Parse error|Uncaught Error/i.test(textoBody);
        const nombreVista = document.querySelector('.nombreVista')?.value || '';
        return {
          ready: document.readyState === 'complete',
          tieneErrorPhp,
          nombreVista
        };
      ");
      $this->assertTrue((bool) ($estadoVista['ready'] ?? false), "La vista '{$rutaLimpia}' no completó su carga en el DOM.");
      $this->assertFalse((bool) ($estadoVista['tieneErrorPhp'] ?? true), "La vista '{$rutaLimpia}' mostró un error fatal de PHP.");
      $this->verificoLaRespuestaHttp($urlVerificar, $rutaLimpia, $timeout);
      return;
    }

    if ($extension === 'css') {
      $I->waitForJS(sprintf("
        const rutaObjetivo = '%s';
        const links = Array.from(document.querySelectorAll('link[rel=\"stylesheet\"]'));
        const linkCoincidente = links.find(link => {
          try {
            const path = new URL(link.href, window.location.origin).pathname;
            return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
          } catch (e) {
            return false;
          }
        });
        if (!linkCoincidente) return false;
        const hojaCargada = Array.from(document.styleSheets).some(sheet => {
          if (!sheet.href) return false;
          try {
            const path = new URL(sheet.href, window.location.origin).pathname;
            return (path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo));
          } catch (e) {
            return false;
          }
        });
        return hojaCargada;
      ", $this->escaparParaJS($rutaLimpia)), $timeout);

      $hrefRecurso = $I->executeJS(sprintf("
        const rutaObjetivo = '%s';
        const link = Array.from(document.querySelectorAll('link[rel=\"stylesheet\"]')).find(l => {
          try {
            const path = new URL(l.href, window.location.origin).pathname;
            return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
          } catch (e) { return false; }
        });
        return link ? link.href : null;
      ", $this->escaparParaJS($rutaLimpia)));
      $this->assertNotEmpty($hrefRecurso, "No se encontró el enlace CSS en el DOM para '{$rutaLimpia}'.");
      $this->verificoLaRespuestaHttp((string) $hrefRecurso, $rutaLimpia, $timeout);
      return;
    }

    if ($extension === 'js') {
      $I->waitForJS(sprintf("
        const rutaObjetivo = '%s';
        const coincideRuta = (urlStr) => {
          try {
            const path = new URL(urlStr, window.location.origin).pathname;
            return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
          } catch (e) {
            return false;
          }
        };
        const scriptCoincidente = Array.from(document.querySelectorAll('script[src]')).find(sc => coincideRuta(sc.src));
        const entradas = performance.getEntriesByType('resource').filter(entry => coincideRuta(entry.name));
        if (scriptCoincidente) {
          return entradas.length === 0 || entradas.some(entry => entry.responseEnd > 0);
        }
        return entradas.some(entry => entry.responseEnd > 0);
      ", $this->escaparParaJS($rutaLimpia)), $timeout);

      $srcRecurso = $I->executeJS(sprintf("
        const rutaObjetivo = '%s';
        const coincideRuta = (urlStr) => {
          try {
            const path = new URL(urlStr, window.location.origin).pathname;
            return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
          } catch (e) {
            return false;
          }
        };
        const script = Array.from(document.querySelectorAll('script[src]')).find(sc => coincideRuta(sc.src));
        if (script) return script.src;
        const entrada = performance.getEntriesByType('resource').find(entry => coincideRuta(entry.name));
        return entrada ? entrada.name : null;
      ", $this->escaparParaJS($rutaLimpia)));
      $this->assertNotEmpty($srcRecurso, "No se encontró el script JS cargado en el DOM ni en recursos para '{$rutaLimpia}'.");
      $this->verificoLaRespuestaHttp((string) $srcRecurso, $rutaLimpia, $timeout);
      return;
    }

    $urlRecurso = $I->executeJS(sprintf("
      const rutaObjetivo = '%s';
      const frame = Array.from(document.querySelectorAll('iframe[src]')).find(el => {
        try {
          const path = new URL(el.src, window.location.origin).pathname;
          return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
        } catch (e) { return false; }
      });
      if (frame) return frame.src;

      const entrada = performance.getEntriesByType('resource').find(entry => {
        try {
          const path = new URL(entry.name, window.location.origin).pathname;
          return path.endsWith('/' + rutaObjetivo) || path.endsWith(rutaObjetivo);
        } catch (e) { return false; }
      });
      if (entrada) return entrada.name;

      const base = window.location.pathname.includes('/proyecto-lacruz-j/')
        ? window.location.origin + '/proyecto-lacruz-j/'
        : window.location.origin + '/';
      return base + rutaObjetivo;
    ", $this->escaparParaJS($rutaLimpia)));

    $this->verificoLaRespuestaHttp((string) $urlRecurso, $rutaLimpia, $timeout);
  }
  public function verificoLaCargaDeLaImagen(string $selectorCss): void {
    $I = $this->getWebDriver();
    $I->seeElement($selectorCss);
    $js = sprintf("
      const img = document.querySelector('%s');
      return img && img.complete && img.naturalWidth > 0;
    ", $this->escaparParaJS($selectorCss));
    $cargo = $I->executeJS($js);
    $this->assertTrue($cargo, "La imagen con selector '{$selectorCss}' no cargó o está rota.");
  }
  private function verificoLaRespuestaHttp(string $urlRecurso, string $rutaOriginal, int $timeout = 15): void {
    $I = $this->getWebDriver();
    $clave = 'res_' . bin2hex(random_bytes(4));
    $I->executeJS("
      window.__verificacionesRecursos = window.__verificacionesRecursos || {};
      const clave = arguments[0];
      const url = arguments[1];
      window.__verificacionesRecursos[clave] = { listo: false, status: 0, ok: false, error: null };
      fetch(url, { method: 'GET', cache: 'no-store', credentials: 'same-origin' })
        .then(resp => {
          window.__verificacionesRecursos[clave] = {
            listo: true,
            status: resp.status,
            ok: resp.status >= 200 && resp.status < 300,
            error: null
          };
        })
        .catch(err => {
          window.__verificacionesRecursos[clave] = {
            listo: true,
            status: 0,
            ok: false,
            error: err ? err.message : 'Error de red'
          };
        });
    ", [$clave, $urlRecurso]);

    $I->waitForJS(sprintf("
      return window.__verificacionesRecursos && window.__verificacionesRecursos['%s'] && window.__verificacionesRecursos['%s'].listo === true;
    ", $clave, $clave), $timeout);

    $resultado = $I->executeJS("
      const res = window.__verificacionesRecursos[arguments[0]];
      delete window.__verificacionesRecursos[arguments[0]];
      return res;
    ", [$clave]);

    $status = (int) ($resultado['status'] ?? 0);
    $ok = (bool) ($resultado['ok'] ?? false);
    $error = $resultado['error'] ?? '';
    $this->assertTrue(
      $ok && $status >= 200 && $status < 300,
      "El recurso '{$rutaOriginal}' ({$urlRecurso}) no cargó con código HTTP de éxito. Código: {$status}. Error: {$error}"
    );
  }
  // #endregion [ CARGA DE RECURSOS (HTML, PHP, CSS, JS...) ] FIN

  // #region [ MANIPULACIÓN DE LA BD ] COMIENZO
  public function actualizoEnBaseDeDatosDePruebas(string $tabla, array $datos, array $criterios, string $bd = 'principal'): int {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $tablaSql = $this->validarIdentificadorSql($tabla);
    $sets = [];
    $parametros = [];
    $i = 0;
    foreach ($datos as $col => $val) {
      $colSql = $this->validarIdentificadorSql($col);
      $param = ":upd_{$i}";
      $sets[] = "{$colSql} = {$param}";
      $parametros[$param] = $val;
      $i++;
    }
    $where = $this->construirClausulaWhere($criterios, $parametros, 'uw');
    $sql = "UPDATE {$tablaSql} SET " . implode(', ', $sets) . ($where !== '' ? " WHERE {$where}" : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->rowCount();
  }
  private function construirClausulaWhere(array $criterios, array &$parametros, string $prefijo = 'w'): string {
    $partes = [];
    $i = 0;
    foreach ($criterios as $columna => $valor) {
      $colSql = $this->validarIdentificadorSql($columna);
      if ($valor === null) {
        $partes[] = "{$colSql} IS NULL";
      } else {
        $param = ":{$prefijo}_{$i}";
        $partes[] = "{$colSql} = {$param}";
        $parametros[$param] = $valor;
        $i++;
      }
    }
    return implode(' AND ', $partes);
  }
  public function ejecutoSqlEnBaseDeDatosDePruebas(string $sql, array $params = [], string $bd = 'principal'): array {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ($stmt->columnCount() > 0) {
      return $stmt->fetchAll();
    }
    return ['rowCount' => $stmt->rowCount()];
  }
  public function insertoEnBaseDeDatosDePruebas(string $tabla, array $datos, string $bd = 'principal'): string {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $tablaSql = $this->validarIdentificadorSql($tabla);
    $columnas = [];
    $marcadores = [];
    $parametros = [];
    $i = 0;
    foreach ($datos as $col => $val) {
      $columnas[] = $this->validarIdentificadorSql($col);
      $param = ":ins_{$i}";
      $marcadores[] = $param;
      $parametros[$param] = $val;
      $i++;
    }
    $sql = "INSERT INTO {$tablaSql} (" . implode(', ', $columnas) . ") VALUES (" . implode(', ', $marcadores) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return (string) $pdo->lastInsertId();
  }
  public function noVeoEnBaseDeDatosDePruebas(string $tabla, array $criterios, string $bd = 'principal'): void {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $tablaSql = $this->validarIdentificadorSql($tabla);
    $parametros = [];
    $where = $this->construirClausulaWhere($criterios, $parametros);
    $sql = "SELECT COUNT(*) FROM {$tablaSql}" . ($where !== '' ? " WHERE {$where}" : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $cantidad = (int) $stmt->fetchColumn();
    $this->assertSame(
      0,
      $cantidad,
      "Se encontró un registro que no debería existir en '{$tabla}' (BD de pruebas '{$bd}') con criterios: " . json_encode($criterios)
    );
  }
  private function obtenerLaConexionDePruebas(string $bd = 'principal'): PDO {
    if ($bd !== 'principal' && $bd !== 'seguridad') {
      $this->fail("Tipo de BD no permitido: '{$bd}'. Usa 'principal' o 'seguridad'.");
    }
    if ($bd === 'principal' && $this->conexionPruebas instanceof PDO) {
      return $this->conexionPruebas;
    }
    if ($bd === 'seguridad' && $this->conexionSeguridadPruebas instanceof PDO) {
      return $this->conexionSeguridadPruebas;
    }
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
    $base = getenv('DB_NAME') ?: 'proyecto_lacruz';
    try {
      if ($this->hasModule('Db')) {
        $dbConfig = $this->getModule('Db')->_getConfig();
        if (!empty($dbConfig['dsn']) && preg_match('/host=([^;]+)/', $dbConfig['dsn'], $mHost)) {
          $host = $mHost[1];
        }
        if (!empty($dbConfig['dsn']) && preg_match('/dbname=([^;]+)/', $dbConfig['dsn'], $mDb)) {
          $base = preg_replace('/_pruebas$/', '', $mDb[1]);
        }
        if (isset($dbConfig['user'])) $user = $dbConfig['user'];
        if (isset($dbConfig['password'])) $pass = $dbConfig['password'];
      }
    } catch (\Throwable $e) {
      // Si el módulo Db no está disponible se utilizan los valores por defecto/entorno.
    }
    $nombreBD = $bd === 'seguridad' ? "{$base}_seguridad_pruebas" : "{$base}_pruebas";
    // Barrera de seguridad estricta para impedir cualquier acceso a las bases de datos de producción
    if (!str_ends_with($nombreBD, '_pruebas')) {
      $this->fail("Bloqueado por seguridad: se intentó conectar a '{$nombreBD}' en lugar de una BD de pruebas (*_pruebas).");
    }
    $pdo = new PDO(
      "mysql:host={$host};dbname={$nombreBD};charset=utf8mb4",
      $user,
      $pass,
      [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]
    );
    if ($bd === 'seguridad') {
      $this->conexionSeguridadPruebas = $pdo;
    } else {
      $this->conexionPruebas = $pdo;
    }
    return $pdo;
  }
  public function obtengoDeBaseDeDatosDePruebas(string $tabla, string $columna, array $criterios, string $bd = 'principal'): mixed {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $tablaSql = $this->validarIdentificadorSql($tabla);
    $colSql = $this->validarIdentificadorSql($columna);
    $parametros = [];
    $where = $this->construirClausulaWhere($criterios, $parametros);
    $sql = "SELECT {$colSql} FROM {$tablaSql}" . ($where !== '' ? " WHERE {$where}" : '') . " LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetchColumn();
  }
  private function validarIdentificadorSql(string $identificador): string {
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identificador)) {
      $this->fail("Identificador SQL inválido: '{$identificador}'.");
    }
    return "`{$identificador}`";
  }
  public function veoEnBaseDeDatosDePruebas(string $tabla, array $criterios, string $bd = 'principal'): void {
    $pdo = $this->obtenerLaConexionDePruebas($bd);
    $tablaSql = $this->validarIdentificadorSql($tabla);
    $parametros = [];
    $where = $this->construirClausulaWhere($criterios, $parametros);
    $sql = "SELECT COUNT(*) FROM {$tablaSql}" . ($where !== '' ? " WHERE {$where}" : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $cantidad = (int) $stmt->fetchColumn();
    $this->assertGreaterThan(
      0,
      $cantidad,
      "No se encontró el registro esperado en '{$tabla}' (BD de pruebas '{$bd}') con criterios: " . json_encode($criterios)
    );
  }
  // #endregion [ MANIPULACIÓN DE LA BD ] FIN

  // #region [ MÉTODOS PARA DEPURAR LAS PRUEBAS ] COMIENZO
  public function hagoUnaCapturaDePantalla(string $pathCapturaPantalla): void {
    $I = $this->getWebDriver();
    $I->makeScreenshot($pathCapturaPantalla);
  }
  // #endregion [ MÉTODOS PARA DEPURAR LAS PRUEBAS ] FIN

}
