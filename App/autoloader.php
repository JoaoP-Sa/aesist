<?php
session_start();
require_once './vendor/autoload.php';

define('ENV', parse_ini_file('.env'));

// abaixo definimos qual o fuso horario que deve ser seguido
date_default_timezone_set('America/Sao_Paulo');

// geracao de token csrf em caso de requisicao get com usuario logado
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['user']) && !isset($_SESSION['csrf_token'])) {
    define('CSRF_TOKEN', md5(uniqid(mt_rand(), true)));
    $_SESSION['csrf_token'] = CSRF_TOKEN;
}

spl_autoload_register(function($class) {
    $filePath = str_replace('\\', '/', $class).'.php';

    if (!str_starts_with($filePath, 'App/')) {
        die("O namespace das classes deve começar sempre com \"App/\", e as classes devem ser 
             declaradas sempre no diretório App.");
    }

    if (file_exists($filePath)) {
        include $filePath;
        return;
    }

    die("Nenhum arquivo \"$filePath\" foi encontrado. Verifique se o nome do arquivo coincide com
    o nome da classe ou se a rota do arquivo solicitado foi definida corretamente.");
});
