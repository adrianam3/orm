<?php
declare(strict_types=1);

class CategoriaEspecifica {
    public ?int $id;
    public string $codigo;
    public string $descripcion;
    public ?int $id_categoria;
    public ?int $id_tipo_pqr;
    public ?int $id_clasificacion;
    public int $estado;

    // Campos de JOIN (solo para mostrar en listado)
    public ?string $categoria_general = null;
    public ?string $tipo_categoria_general = null;
    public ?string $tipo_pqr = null;
    public ?string $clasificacion_pqr = null;

    public function __construct(
        ?int $id = null,
        string $codigo = "",
        string $descripcion = "",
        ?int $id_categoria = null,
        ?int $id_tipo_pqr = null,
        ?int $id_clasificacion = null,
        int $estado = 1
    ) {
        $this->id = $id;
        $this->codigo = $codigo;
        $this->descripcion = $descripcion;
        $this->id_categoria = $id_categoria;
        $this->id_tipo_pqr = $id_tipo_pqr;
        $this->id_clasificacion = $id_clasificacion;
        $this->estado = $estado;
    }
}
