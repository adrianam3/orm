<?php
declare(strict_types=1);

class Clasificacion {
    public ?int $id;
    public string $nombre;
    public ?string $descripcion;
    public int $estado;

    public function __construct(?int $id=null, string $nombre="", ?string $descripcion=null, int $estado=1) {
        $this->id = $id; $this->nombre = $nombre; $this->descripcion = $descripcion; $this->estado = $estado;
    }
}
