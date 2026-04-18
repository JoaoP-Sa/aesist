<?php

namespace App;

use PDO;
use PDOException;

class Database
{
    public PDO $connection;
    public static Database $instance;

    public function connect(string $host, string $dbname, string $user, string $password): void
    {
        try {
            $this->connection = new PDO("mysql:host=$host;dbname=$dbname", $user, $password, [
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4;"
            ]);

            $this->connection->query("SET GLOBAL time_zone = 'America/Sao_Paulo'");
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            echo $e->getMessage();
            die();
        }
    }

    public static function singleton(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function rawQuery(string $query, array $bindData = []): array|bool
    {
        $stmt = $this->connection->prepare($query);
        $result = $stmt->execute($bindData);

        if ($result) {
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $result;
        }

        return $result;
    }

    public function select(
        string $table, 
        array|int $where = 0, 
        array $columns = [], 
        array $orderBy = [],
        ?int $limit = null,
        ?int $offset = null
    ): array
    {
        $columnsSelector = count($columns) ? implode(', ', $columns) : '*';

        $query = "SELECT $columnsSelector FROM $table";
        $params = [];

        //se $where for 0 (valor padrao) a query pegara todas as linhas da tabela
        if ($where || is_array($where) && count($where)) {
            $query .= " WHERE ";
            
            if (is_numeric($where)) {
                $query .= "id = :id";
                $params[':id'] = $where;
            }
    
            /*se o $where for um array e necessario informar a coluna e o valor, dessa 
            forma: ['coluna' => $valor] */
            if (is_array($where)) {
                $whereColumns = [];

                foreach ($where as $column => $value) {
                    $params[":$column"] = $value;
                    $whereColumns[] = "$column = :$column";
                }

                $whereColumns = implode(" AND ", $whereColumns);
                $query .= $whereColumns;
            }
        }

        if (count($orderBy)) {
            $orderByString = implode(', ', $orderBy);
            $query .= " ORDER BY $orderByString";
        }

        if ($limit && is_integer($limit)) {
            $limit = (int) $limit;
            $query .= " LIMIT {$limit}";
        }

        if ($offset && is_integer($offset)) {
            $offset = (int) $offset;
            $query .= " OFFSET {$offset}";
        }
        
        $stmt = $this->connection->prepare($query);
        $result = $stmt->execute($params);

        if ($result) {
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (is_numeric($where) && $where && count($result)) {
                $result = $result[0];
            }

            return $result;
        }

        return [];
    }

    public function insert(string $table, array $columns, array $data): bool
    {
        $stringColumns = implode(', ', $columns);
        $query = "INSERT INTO $table ($stringColumns) VALUES";

        $stringValues = "";
        $bindColumnValues = [];

        /*as 2 variaveis abaixo so serao usadas se for feita insercao de multiplos registros*/
        $arrayMultipleValues = [];
        $row = 0;

        foreach ($data as $column => $value) {
            /*se o array for multidimensional fica subentendido que sera uma insercao de 
              multiplos registros na tabela*/
            if (isArrayMultiDimensional($data)) {
                $arrayValues = [];

                foreach ($value as $valueColumn => $valueData) {
                    $columnName = $valueColumn.$row;
                    $arrayValues[] = ":$columnName";

                    $bindColumnValues[":$columnName"] = $valueData;
                }

                $arrayMultipleValues[] .= '('.implode(', ', $arrayValues).')';
                $row++;
            } else {
                $arrayValues[] = ":$column";
                $bindColumnValues[":$column"] = $value;
                
                $stringValues = implode(', ', $arrayValues);
            }
        }

        if (!isArrayMultiDimensional($data)) {
            $stringValues = "($stringValues)";
        } else {
            $stringValues = implode(', ', $arrayMultipleValues);
        }

        $query .= " " . $stringValues;
        $stmt = $this->connection->prepare($query);
        
        return $stmt->execute($bindColumnValues);
    }

    /*se o $where for um array e necessario informar a coluna e o valor, dessa 
      forma: ['coluna' => $valor], ja o $data devera seguir esse formato sempre. */
    public function update(string $table, array $data, array|int $where): bool 
    {
        $query = "UPDATE $table SET ";
        $params = [':updated_by_user_id' => $data['updated_by_user_id']];

        unset($data['id']);

        $arraySetValues = [];
    
        foreach ($data as $column => $value) {
            $arraySetValues[] = "$column = :$column";
            $params[":$column"] = $value;
        }

        $stringSetValues = implode(', ', $arraySetValues);
        $query .= "$stringSetValues WHERE ";

        $arrayWhereValues = [];

        if (is_array($where) && count($where)) {
            foreach ($where as $column => $value) {
                if (isset($params[":$column"])) {
                    $arrayWhereValues[] = "$column = :{$column}ActualValue";
                    $params[":{$column}ActualValue"] = $value;
                } else {
                    $arrayWhereValues[] = "$column = :$column";
                    $params[":$column"] = $value;
                }
            }

            $stringWhereValues = implode(' AND ', $arrayWhereValues);
            $query .= $stringWhereValues;
        }

        if (is_numeric($where) && $where) {
            $query .= "id = :id";
            $params[':id'] = $where;
        }

        $stmt = $this->connection->prepare($query);
        return $stmt->execute($params);
    }

    public function delete(string $table, array|int $where, bool $softDelete = true): bool 
    {
        $query = $softDelete ? 'UPDATE ' : 'DELETE FROM ';
        $query .= "$table ";

        $params = [];
        $userID = $_SESSION['user']['id'];

        if ($softDelete) {
            $query .= "SET deleted_by_user_id = :user_id, deleted_at = NOW() WHERE ";
            $whereArray = [];

            if (is_array($where)) {
                foreach ($where as $column => $value) {
                    $whereArray[] = "$column = :$column";
                    $params[":$column"] = $value;
                }

                $whereString = implode(' AND ', $whereArray);
                $query .= $whereString;
            }

            if (is_numeric($where) AND $where) {
                 $query .= "id = :id";
                 $params[':id'] = $where;
            }

            $params[':user_id'] = $userID;
        } else {
            $query .= "WHERE ";

            if (is_array($where)) {
                $whereArray = [];

                foreach ($where as $column => $value) {
                    $whereArray[] = "$column = :$column";
                    $params[":$column"] = $value;
                }

                $whereString = implode(' AND ', $whereArray);
                $query .= $whereString;
            }

            if (is_numeric($where) AND $where) {
                 $query .= "id = :id";
                 $params[':id'] = $where;
            }
        }

        $stmt = $this->connection->prepare($query);
        return $stmt->execute($params);
    }
}
