<?php
namespace App\Services;

use App\Models\User;

class AuthService 
{

    public function create(User $userModel, array $data): void
    {
        $response = [];

        if ($userModel->checkIfEmailIsAlreadyInUse($data['email'])) {
            $response[] = 'Este email já foi cadastrado no sistema.';
        }

        if (!count($response)) {
            unset($data['confirm_password']);
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

            if ($userModel->create($data)) {
                http_response_code(200);
                echo json_encode('Usuário registrado com sucesso.');

                return;
            }
        }

        http_response_code(500);
        echo json_encode($response);
    }

    public function update(User $userModel, array $data)
    {
        $response = [];

        if (strlen($data['name']) < 3) {
            $response['name'] = 'O campo <b>NOME</b> precisa ter pelo menos 3 letras.';
        }

        if (!$data['email']) {
            $response['email'] = 'O campo <b>EMAIL</b> é obrigatório.';
        }

        if (!FILTER_VAR($data['email'], FILTER_VALIDATE_EMAIL)) {
            $response['email'] = 'O campo <b>EMAIL</b> precisa ser um email válido.';
        }

        if ($userModel->checkIfEmailIsAlreadyInUse($data['email']) && $data['email'] !== $_SESSION['user']['email']) {
            $response['email'] = 'Este email já foi cadastrado no sistema.';
        }

        if (isset($data['password']) && $data['password'] !== $data['confirm_password']) {
            $response['password'] = 'O campo <b>SENHA</b> e o campo <b>CONFIRMAR SENHA</b> precisam ser idênticos.';
        }

        $regex = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';

        if (isset($data['password']) && !preg_match($regex, $data['password'])) {
            $response['password'] = 'O campo <b>SENHA</b> precisa atender a todos os requisitos especificados no formulário.';
        }

        if (!count($response)) {
            if (isset($data['password'])) {
                unset($data['confirm_password']);
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            if (isset($data['picture_path'])) {
                $fileExt = pathinfo($data['picture_path']['name'], PATHINFO_EXTENSION);
                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg', 'tiff', 'ico'];

                if (!in_array($fileExt, $allowedExt)) {
                    $response['picture_path'] = "O Arquivo no Campo <b>Foto de Perfil</b> Deve Ser de Imagem.";
                }

                if (getConvertedByteSize($data['picture_path']['size']) > 2) {
                    $response['picture_path'] = "O Tamanho do Arquivo no Campo <b>Foto de Perfil</b> é Muito Grande, Tente Enviar Algum que Tenha no Máximo 2MB.";
                    unset($data['picture_path']);
                    
                    if (isset($_SESSION['user']['user_image_path']) && $_SESSION['user']['user_image_path']) {
                        $data['user_image_path'] = $_SESSION['user']['user_image_path'];
                    }
                } else if (!count($response)) {
                    /*apartir deste ponto o $data['picture_path'] passa a ser somente a rota do arquivo,
                    e nao mais o arquivo em si*/
                    $image = $data['picture_path'];
                    $data['user_image_path'] = $this->saveUserImage($image);

                    unset($data['picture_path']);
                }
            }

            if ($userModel->update($data, $_SESSION['user']['id'])) {
                $_SESSION['user'] = [
                    ...$_SESSION['user'],
                    'name'            => $data['name'],
                    'user_image_path' => $data['user_image_path'] ?? $_SESSION['user']['user_image_path'],
                    'email'           => $data['email'],
                ];

                header('location: '.routePath('user.index'));
                return;
            }
        }

        $_SESSION['errors'] = $response;
        header('location: '.routePath('auth.edit'));
    }

    public function authenticate(string $email, string $password, User $userModel): void
    {
        $response = [];

        if ($email && $password) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $response[] = 'O <b>Email</b> inserido precisa ser um <b>Email</b> válido.';
            } else {
                $user = $userModel->selectUserByEmail($email);
        
                if (count($user)) {
                    $checkedPassword = password_verify($password, $user['password']);
                    
                    if ($checkedPassword) {
                        $_SESSION['user']['id']              = $user['id'];
                        $_SESSION['user']['name']            = $user['name'];
                        $_SESSION['user']['user_image_path'] = $user['user_image_path'];
                        $_SESSION['user']['email']           = $user['email'];
                        
                        header('location: '.routePath('user.index'));
                        return;
                    }
                }
    
                $response[] = '<b>Email</b> e/ou <b>Senha</b> incorreto(s).';
            }
        } else {
            $response[] = 'Ambos os campos <b>Email</b> e <b>Senha</b> precisam ser preenchidos.';
        }
    
        if (count($response)) {
            $_SESSION['errors'] = $response;
        }

        header('location: '.routePath('auth.index'));
    }

    private function saveUserImage(array $image): string|bool
    {
        $fileName = $image['name'];
        $tmpName = $image['tmp_name'];

        return saveFile('users', $fileName, $tmpName, 'image');
    }
}