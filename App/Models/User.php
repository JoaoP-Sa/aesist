<?php
namespace App\Models;

use App\Database;

class User
{
    private Database $connection;
    private string $table = 'users';

    public function __construct()
    {
        $this->connection = Database::singleton();
    }

    public function create(array $data): bool
    {
        $columns = ['name', 'email', 'password'];
        return $this->connection->insert($this->table, $columns, $data);
    }

    public function selectUserByEmail(string $email): array
    {
        $where = ['email' => $email];
        return $this->connection->select($this->table, $where)[0] ?? [];
    }

    public function checkIfEmailIsAlreadyInUse(string $email): bool
    {
        return (bool) count($this->selectUserByEmail($email));
    }

    public function update(array $data, int $id): bool
    {
        $data['updated_by_user_id'] = $_SESSION['user']['id'];
        return $this->connection->update($this->table, $data, $id);
    }
}