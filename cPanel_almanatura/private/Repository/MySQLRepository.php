<?php
/**
 * Repositorio MySQL
 */

namespace AlmaNatura\Repository;

class MySQLRepository implements DataRepositoryInterface
{
    private $connection;

    public function connect()
    {
        try {
            $this->connection = new \mysqli(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME
            );

            if ($this->connection->connect_error) {
                throw new \Exception("Error de conexión: " . $this->connection->connect_error);
            }

            $this->connection->set_charset(DB_CHARSET);
            return true;
        } catch (\Exception $e) {
            error_log("Error de conexión MySQL: " . $e->getMessage());
            return false;
        }
    }

    public function getEventos()
    {
        if (!$this->connection) {
            return [];
        }

        $query = "SELECT * FROM eventos ORDER BY fecha DESC";
        $result = $this->connection->query($query);
        
        if (!$result) {
            return [];
        }

        $eventos = [];
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }

        return $eventos;
    }

    public function getEventoById($id)
    {
        if (!$this->connection) {
            return null;
        }

        $id = intval($id);
        $query = "SELECT * FROM eventos WHERE id = $id LIMIT 1";
        $result = $this->connection->query($query);

        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        return null;
    }

    public function saveInscripcion($data)
    {
        if (!$this->connection) {
            return false;
        }

        $nombre = $this->connection->real_escape_string($data['nombre'] ?? '');
        $email = $this->connection->real_escape_string($data['email'] ?? '');
        $evento_id = intval($data['evento_id'] ?? 0);

        $query = "INSERT INTO inscripciones (nombre, email, evento_id, fecha_inscripcion) 
                  VALUES ('$nombre', '$email', $evento_id, NOW())";

        return $this->connection->query($query);
    }

    public function getInscripciones()
    {
        if (!$this->connection) {
            return [];
        }

        $query = "SELECT * FROM inscripciones ORDER BY fecha_inscripcion DESC";
        $result = $this->connection->query($query);

        if (!$result) {
            return [];
        }

        $inscripciones = [];
        while ($row = $result->fetch_assoc()) {
            $inscripciones[] = $row;
        }

        return $inscripciones;
    }

    public function __destruct()
    {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}
