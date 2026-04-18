<?php

use App\Container;
use App\Router\Route;

use Twig\Environment;
use Twig\TwigFunction;

function render (string $template, array $context = []): void
{
    $twigInstance = Container::singleton()->get(Environment::class);
    $twigInstance->addGlobal('session', $_SESSION);
    $twigInstance->addFunction(new TwigFunction('routePath', 'routePath'));

    echo $twigInstance->render($template, $context);
};


/*essa funcao tem o mesmo principio da funcao acima, porem e usada em casos que o template precisa
  ser retornado atraves de alguma requisicao AJAX por exemplo, ou em outros cenarios parecidos*/
function renderString(string $template, array $context = []): string
{
    $twigInstance = Container::singleton()->get(Environment::class);
    $twigInstance->addGlobal('session', $_SESSION);
    $twigInstance->addFunction(new TwigFunction('routePath', 'routePath'));

    return $twigInstance->render($template, $context);
}


//para usar o metodo abaixo devemos fornecer o nome da rota e os parametros que ela espera, e
//a chave desses parametros deve ser o nome deles, ex: se existir uma rota chamada "user.edit" e a rota
//for igual a "/{user}/edit" devemos chamar o metodo abaixo assim: routePath("user.edit", ["user"] => 1), e
//o metodo ira retornar a string "/1/edit"
function routePath(string $routeName, array $params = []): string
{
    $path = Route::singleton()->getRouteByName($routeName);

    //a regex abaixo verifica se uma rota possui parametros entre {} e os captura
    $regex = "/\{(.*?)}/";
    $urlParams = [];

    if (preg_match_all($regex, $path, $urlParams)) {
        unset($urlParams[0]);
        $urlParams = $urlParams[1];
    } else {
        $urlParams = [];
    }

    if (count($params) < count($urlParams)) {
        throw new ErrorException('A quantidade de parâmetros de url fornecidos é menor que a necessária para esta rota.');
    }

    foreach($urlParams as $urlParam) {
        if (isset($params[$urlParam])) {
            $path = str_replace('{'.$urlParam.'}', $params[$urlParam], $path);
        }
    }

    return $path;
}

function isArrayMultiDimensional(array $array): bool {
    foreach ($array as $value) {
        if (is_array($value)) {
            return true;
        }
    }

    return false;
}

function getConvertedByteSize(int $value, string $byteSize = 'MB'): int | float 
{
    $sizes = [
        'KB' => 1024,
        'MB' => 1024 * 1024,
        'GB' => 1024 * 1024 * 1024,
        'TB' => 1024 * 1024 * 1024 * 1024
    ];

    return $value / $sizes[$byteSize];
}

function saveFile(string $saveFolder, string $fileName, string $tmpName, string $fileType): string|bool
{
    $pathToSave = "public/$saveFolder/$fileType/";
    $fileID = uniqid();

    $ext = pathinfo($fileName, PATHINFO_EXTENSION);

    if (!is_dir($pathToSave)) {
        /*se o diretorio nao existir ele e criado recursivamente, o que significa que todos os
          subdiretorios apartir dele tambem serao criados, o que nao acontece caso o terceiro param
          do mkdir esteja falso*/
        mkdir($pathToSave, 0777, true);
    }

    $pathToSave .= "$fileID.$ext";

    if (move_uploaded_file($tmpName, $pathToSave)) {
        return $pathToSave;
    }

    return false;
}

/*o metodo abaixo retorna false se a data/hora informada for invalida*/
function threatDatetime(string $date): string|bool
{
    $threatedDate = str_replace('/', '-', $date);

    $explodedDatetime = explode(' ', $threatedDate);
    $explodedDate = explode('-', $explodedDatetime[0]);
    $explodedTime = explode(':', $explodedDatetime[1]);

    $day = $explodedDate[0];
    $month = $explodedDate[1];
    $year = $explodedDate[2];
    
    $isDateValid = checkdate($month, $day, $year);

    $hour = $explodedTime[0];
    $minute = $explodedTime[1];

    $isValidHour = (int)$hour >= 0 && (int)$hour <= 23;
    $isValidMinute = (int)$minute >= 0 && (int)$minute <= 59;

    $isValidTime = $isValidHour && $isValidMinute;

    return $isDateValid && $isValidTime ? date('Y-m-d H:i', strtotime($threatedDate)) : false;
}

/*o metodo abaixo retorna false se a data informada for invalida*/
function threatDate(string $date): string|bool
{
    $threatedDate = str_replace('/', '-', $date);

    $explodedDate = explode('-', $threatedDate);

    $day = $explodedDate[0];
    $month = $explodedDate[1];
    $year = $explodedDate[2];
    
    $isDateValid = checkdate($month, $day, $year);

    return $isDateValid ? date('Y-m-d', strtotime($threatedDate)) : false;
}
