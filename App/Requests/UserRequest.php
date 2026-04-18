<?php
namespace App\Requests;

class UserRequest
{
    public function validate(array $data): array|bool
    {
        $response = [];

        if (strlen($data['name']) < 3) {
            $response[] = 'O campo <b>NOME</b> precisa ter pelo menos 3 letras.';
        }

        if (!$data['email']) {
            $response[] = 'O campo <b>EMAIL</b> é obrigatório.';
        }

        if (!FILTER_VAR($data['email'], FILTER_VALIDATE_EMAIL)) {
            $response[] = 'O campo <b>EMAIL</b> precisa ser um email válido.';
        }

        if (!$data['password']) {
            $response[] = 'O campo <b>SENHA</b> é obrigatório.';
        }

        if ($data['password'] && $data['password'] !== $data['confirm_password']) {
            $response[] = 'O campo <b>SENHA</b> e o campo <b>CONFIRMAR SENHA</b> precisam ser idênticos.';
        }

        $regex = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';

        if ($data['password'] && !preg_match($regex, $data['password'])) {
            $response[] = 'O campo <b>SENHA</b> precisa atender a todos os requisitos especificados no formulário.';
        }

        return count($response) ? $response : true;
    }
}