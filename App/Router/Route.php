<?php

namespace App\Router;

use App\Container;

class Route
{
    protected static Route $instance;
    protected string $prefix;

    protected array $get = [];
    protected array $post = [];
    protected array $put = [];
    protected array $delete = [];

    protected array $routeNames = [];
    protected array $middlewareMethods = [];

    public static function singleton(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new Self();
            self::$instance->requireRoutesPath();
        }

        return self::$instance;
    }

    private function requireRoutesPath(): void
    {
        $ignore = ['.', '..', 'Route.php', 'middleware.php'];
        $files = array_filter(scandir(__DIR__), fn($item) => (!in_array($item, $ignore)));

        foreach ($files as $file) {
            require __DIR__ . "/$file";
        }
    }

    /*
    o metodo abaixo pega uma rota atraves do nome, que e um valor definido em web.php ou api.php
    no grupo de rotas, no caso o nome de uma rota e o quinto valor (indice 4) do array da rota
    */
    public function getRouteByName(string $name): ?string
    {
        return $this->routeNames[$name] ?? null;
    }

    /*
    o metodo abaixo serve apenas para definir um prefixo para as rotas de um determinado grupo,
    exemplos: "/api/users", "/api/groups", ambos possuem o prefiro "api", que pode ser definido
    abaixo
    */
    public static function setPrefix(string $prefix): self
    {
        self::$instance->prefix = $prefix;
        return self::$instance;
    }

    /*
    o metodo abaixo pode receber tanto um metodo quanto um array de metodos, que serao executados
    toda vez que uma rota dentro de um determinado grupo for acessada
    */
    public static function middleware(array $callbacks): self
    {
        self::$instance->middlewareMethods = $callbacks;
        return self::$instance;
    }

    /* o metodo abaixo e responsavel por definir as rotas */
    public static function setRoutes(array $routes): void
    {
        $selfInstance = self::$instance;

        foreach ($routes as $route) {
            $routeInfo = [];

            $routeIndex = ($selfInstance->prefix ?? '') . $route[1];

            $routeInfo['class'] = $route[2];
            $routeInfo['method'] = $route[3];
            $routeInfo['path'] = $routeIndex;

            if (isset($selfInstance->middlewareMethods) && count($selfInstance->middlewareMethods)) {
                $routeInfo['middlewareMethods'] = $selfInstance->middlewareMethods;
            }

            if (preg_match('/\{.*?}/', $routeIndex)) {
                $routeParams = [];

                preg_match_all('/\{(.*?)}/', $routeIndex, $routeParams);
                $routeParams = $routeParams[1];
                $routeInfo['params'] = $routeParams;
            }

            $selfInstance->{strtolower($route[0])}[$routeIndex] = (object)$routeInfo;
            $selfInstance->routeNames[$route[4]] = ($selfInstance->prefix ?? '') . $route[1];
        }

        unset($selfInstance->middlewareMethods);
        unset($selfInstance->prefix);
    }

    //o metodo abaixo ira chamar os metodos definidos no middleware (caso haja algum)
    private function callMiddlewareMethods(array $methods): void
    {
        require __DIR__."/middleware.php";

        $mustContinue = true;

        foreach($methods as $method) {
            $mustContinue = $method();
        }

        if (!$mustContinue) {
            die('Requisição Rejeitada');
        }
    }

    public function chooseControllerAndMethod(Container $container): void
    {
        $http_method = $_SERVER['REQUEST_METHOD'];
        $uri = $_SERVER['REQUEST_URI'];

        /* 
        o if abaixo previne que rotas que contenham parametros get nao sejam encontradas no
        array de rotas deste container
        */
        if ($http_method === 'GET' && str_contains($uri, '?')) {
            $uri = array_key_first($_GET);
            unset($_GET[$uri]);

            $uri = '/'.$uri;
        }

        $url = urldecode($uri);

        $routes = $this->{strtolower($http_method)};
        $routeInfo = $routes[$uri] ?? null;

        if (isset($routeInfo->middlewareMethods)) {
            $this->callMiddlewareMethods($routeInfo->middlewareMethods);
        }

        if ($routeInfo) {
            $class = $routeInfo->class;
            $method = $routeInfo->method;

            $container->buildAndCallClassMethod($class, $method);
            return;
        }

        /*
        dessa linha pra baixo o metodo so continua rodando caso a rota na url nao bata com
        nenhuma rota armazenada nessa classe, e isso pode acontecer caso a rota realmente nao
        exista ou caso ela espere receber parametros de URL (exemplo: /athlete/{athlete}/edit,
        que espera receber um id (valor inteiro) no {athlete}), e nesse caso fazemos a tratativa
        desses parametros abaixo
        */
        $routePaths = array_keys($routes);

        foreach($routePaths as $path) {
            //a regex abaixo verifica se uma rota possui parametros entre {}
            $regex = "#^".preg_replace('/\{[^}]+\}/', '([^/]+)', $path)."$#";
            $matches = [];

            if (preg_match($regex, $url, $matches)) {
                $routeInfo = $routes[$path];
                
                $class = $routeInfo->class;
                $method = $routeInfo->method;
                $urlParams = $routeInfo->params;

                unset($matches[0]);

                $methodURLParams = [];

                $matchesIndex = 1;

                foreach($urlParams as $param) {
                    $methodURLParams[$param] = $matches[$matchesIndex];
                    $matchesIndex++;
                }

                $container->buildAndCallClassMethod($class, $method, $methodURLParams);

                /*
                abaixo foi inserido um return ao inves de um break porque caso haja algum match
                na rota com parametro nao ha mais motivo pra continuar executando este metodo
                ate o final, alem disso o include do arquivo 404.php abaixo estava sendo executado 
                na resposta das requisicoes das rotas com parametro
                */ 
                return;
            }
        }

        /*
        o codigo abaixo so sera executado caso o usuario realmente tente acessar uma rota
        completamente inexistente
        */
        include '404.php';
        die();
    }
}
