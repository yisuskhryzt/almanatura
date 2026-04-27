<?php
/**
 * Interfaz del Repositorio de Datos
 */

namespace AlmaNatura\Repository;

interface DataRepositoryInterface
{
    public function connect();
    public function getEventos();
    public function getEventoById($id);
    public function saveInscripcion($data);
    public function getInscripciones();
}
