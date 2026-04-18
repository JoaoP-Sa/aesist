<?php
declare(strict_types=1);

/*abaixo faco uma verificacao do que esta sendo requisitado, e caso o que esteja sendo requisitado
seja um arquivo ao inves de uma rota o codigo redireciona para uma pagina de erro e
morre aqui mesmo*/
$uri = $_SERVER['REQUEST_URI'];
$isAFile = isset(pathinfo($uri)['extension']);

if ($isAFile) {
  include '404.php';
  die();
}

/*abaixo e feito o registro de todas as requisicoes feitas na aplicacao, uma vez que todas elas caem
  neste arquivo, o que e util para ajudar a investigar certos problemas*/
file_put_contents('log.txt', date('Y-m-d H:i:s') . ' - Requisição recebida: .' . $_SERVER['REQUEST_URI'] . PHP_EOL, FILE_APPEND);

use App\Container;
use App\Router\Route;

require_once __DIR__.'/App/autoloader.php';
require_once __DIR__.'/App/helpers/global.php';
require_once __DIR__.'/App/connection.php';

$templateLoader = new \Twig\Loader\FilesystemLoader(__DIR__.'/src/views');

$container = Container::singleton();
$container->set(\Twig\Environment::class, fn() => (new \Twig\Environment($templateLoader)));

Route::singleton()->chooseControllerAndMethod($container);
