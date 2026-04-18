<?php
namespace App\Controllers;

use App\Models\User;
use App\Requests\UserRequest;
use App\Services\AuthService;

class AuthController
{
    public function index()
    {
        render('pages/auth/login.html.twig');
        unset($_SESSION['errors']);
    }

    public function register()
    {
        render('pages/auth/register.html.twig');
    }

    public function create(UserRequest $userRequest, AuthService $authService, User $userModel)
    {
        $data = [
            'name'             => $_POST['name'],
            'email'            => $_POST['email'],
            'password'         => $_POST['password'],
            'confirm_password' => $_POST['confirm_password']
        ];

        $response = $userRequest->validate($data);

        header('Content-type: application/json');

        if (!is_array($response)) {
            $authService->create($userModel, $data);
            return;
        }

        http_response_code(500);
        echo json_encode($response);
    }

    public function edit()
    {
        render('pages/my-account.html.twig', ['errors' => $_SESSION['errors'] ?? null]);
        unset($_SESSION['errors']);
    }

    public function update(AuthService $authService, User $userModel)
    {
        $data = [
            'name'             => $_POST['name'],
            'email'            => $_POST['email'],
            'password'         => $_POST['password'],
            'confirm_password' => $_POST['confirm_password']
        ];

        if (isset($_FILES['picture_path']) && $_FILES['picture_path']['size']) {
            $data['picture_path'] = $_FILES['picture_path'];
        }

        $data = array_filter($data, fn($item) => $item !== '');
        $authService->update($userModel, $data);
    }

    public function authenticate(AuthService $authService, User $userModel)
    {
        $email = $_POST['email'];
        $password = $_POST['password'];

        $authService->authenticate($email, $password, $userModel);
    }

    public function logout()
    {
        session_destroy();
        header('location: '.routePath('auth.index'));
    }
}