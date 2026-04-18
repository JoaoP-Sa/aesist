<?php
/*
todos as funcoes que forem declaradas neste arquivo estarao disponiveis para serem utilizados
como middlewares nas rotas definidas no arquivo web.php e api.php. vale ressaltar que todos os
metodos devem retornar true caso a requisicao possa continuar normalmente, caso contrario
nao sera possivel dar continuidade com ela
*/

/*o metodo abaixo so permite o acesso a uma rota se o usuario estiver autenticado, e em requisicoes
  diferentes de GET o metodo abaixo tambem verifica se o csrf token foi enviado e se e valido*/
function auth(): bool
{
    if (isset($_SESSION['user'])) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $_POST['csrf'] === $_SESSION['csrf_token'];
        }

        return true;
    }

    header('location: ' . routePath('auth.index'));
    return false;
}

//o metodo abaixo so permite o acesso a uma rota se o usuario nao estiver autenticado
function unlogged(): bool
{
    if (isset($_SESSION['user'])) {
        header('location: ' . routePath('user.index'));
        return false;
    }

    return true;
}
