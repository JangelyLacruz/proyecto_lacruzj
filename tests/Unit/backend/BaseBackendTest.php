<?php

declare(strict_types=1);

namespace Tests\Unit\Backend;

use Codeception\Test\Unit;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;

abstract class BaseBackendTest extends Unit
{
    protected const BASE_URI = 'http://localhost:8090/proyecto-lacruz-j/';

    protected static ?Client $client = null;
    protected static string $csrfToken = '';

    protected string $vistaCsrf = '';

    protected function _before(): void
    {
        if (self::$client !== null) {
            return;
        }

        $cookies = new CookieJar();
        $cookies->setCookie(new SetCookie([
            'Name'   => 'TEMP',
            'Value'  => 'true',
            'Domain' => 'localhost',
            'Path'   => '/',
        ]));

        self::$client = new Client([
            'base_uri'        => self::BASE_URI,
            'cookies'         => $cookies,
            'http_errors'     => false,
            'connect_timeout' => 5,
            'timeout'         => 30,
        ]);

        self::$client->get('usuarios/login');
        $resLogin = self::$client->post('usuarios/login', [
            'headers'     => ['X-ES-AJAX' => 'true'],
            'form_params' => [
                'accion'              => 'iniciarSesion',
                'usuario_usuario'     => 'jangely23',
                'contrasena1_usuario' => '12345678',
            ],
        ]);

        $jsonLogin = json_decode((string) $resLogin->getBody(), true);
        if (($jsonLogin['tipo'] ?? '') !== 'redireccionar' && ($jsonLogin['icono'] ?? '') !== 'success') {
            $this->fail('Falló el inicio de sesión: ' . json_encode($jsonLogin));
        }

        $htmlVista = (string) self::$client->get($this->vistaCsrf)->getBody();
        preg_match('/<meta[^>]*name=["\']TOKEN_CSRF["\'][^>]*content=["\']([^"\']+)["\']/i', $htmlVista, $m);
        self::$csrfToken = $m[1] ?? '';

        if (empty(self::$csrfToken)) {
       
            preg_match('/<input[^>]*name=["\']TOKEN_CSRF["\'][^>]*value=["\']([^"\']+)["\']/i', $htmlVista, $m2);
            self::$csrfToken = $m2[1] ?? '';
        }
        var_dump("TOKEN EXTRAIDO DE LA VISTA: " . self::$csrfToken); 
    }

    protected function headersAjax(): array
    {
        $headers = [
            'X-ES-AJAX'        => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IP-DISPOSITIVO' => '127.0.0.1',
            'Accept'           => 'application/json, text/plain, */*',
        ];

        if (self::$csrfToken !== '') {
            $headers['X-TOKEN-CSRF'] = self::$csrfToken;
        }

        return $headers;
    }

    protected function postAjax(string $ruta, array $campos, int $statusEsperado = 200): array
    {
        if (self::$csrfToken !== '') {
            $campos['csrf_token'] = self::$csrfToken;
        }
        
        $res = self::$client->post($ruta, [
            'headers'     => $this->headersAjax(),
            'form_params' => $campos,
        ]);

        $status = $res->getStatusCode();
        $body = (string) $res->getBody();

        $this->assertStringNotContainsString('Fatal error', $body);
        $this->assertStringNotContainsString('Parse error', $body);
        $this->assertStringNotContainsString('Uncaught', $body);
        
        $this->assertEquals($statusEsperado, $status, "Esperaba HTTP {$statusEsperado}, recibió {$status}. Body: " . substr($body, 0, 300));

        $json = json_decode($body, true);
        $this->assertIsArray($json, 'Respuesta no es JSON válido: ' . substr($body, 0, 300));

        return $json;
    }
}