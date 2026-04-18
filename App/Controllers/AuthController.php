<?php
namespace App\Controllers;

class AuthController
{
    public function index()
    {
        render('pages/auth/login.html.twig');
    }
}