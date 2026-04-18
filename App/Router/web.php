<?php
/*
 A estrutura do array da rota no método setRoutes deve ser a seguinte: 

    ['método_http', '/rota', Controller::class, 'metodo_do_controller_que_queremos_chamar', 'nome_da_rota']

 Um exemplo disso seria: ['GET', '/home', HomeController::class, 'index', 'home.index']
*/

use App\Controllers\AuthController;
use App\Router\Route;

Route::middleware(['auth'])->setRoutes([

]);

Route::middleware(['unlogged'])->setRoutes([
    ['GET', '/login', AuthController::class, 'index', 'auth.index']
]);