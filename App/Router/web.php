<?php
/*
 A estrutura do array da rota no método setRoutes deve ser a seguinte: 

    ['método_http', '/rota', Controller::class, 'metodo_do_controller_que_queremos_chamar', 'nome_da_rota']

 Um exemplo disso seria: ['GET', '/home', HomeController::class, 'index', 'home.index']
*/

use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Router\Route;

Route::middleware(['auth'])->setRoutes([
    ['GET', '/', UserController::class, 'index', 'user.index'],
    ['GET', '/logout', AuthController::class, 'logout', 'auth.logout'],
]);

Route::middleware(['unlogged'])->setRoutes([
    ['GET', '/login', AuthController::class, 'index', 'auth.index'],
    ['GET', '/registrar', AuthController::class, 'register', 'auth.register'],
    ['POST', '/criar', AuthController::class, 'create', 'auth.create'],
    ['POST', '/autenticar', AuthController::class, 'authenticate', 'auth.authenticate'],
]);