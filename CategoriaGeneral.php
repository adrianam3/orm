<?php
declare(strict_types=1);

class CategoriaGeneral {
    public ?int $id;
    public string $codigo;
    public string $nombre;
    public ?string $tipo;
    public int $estado;

    public function __construct(?int $id=null, string $codigo="", string $nombre="", ?string $tipo=null, int $estado=1) {
        $this->id=$id; $this->codigo=$codigo; $this->nombre=$nombre; $this->tipo=$tipo; $this->estado=$estado;
    }
}
