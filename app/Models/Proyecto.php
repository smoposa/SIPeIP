<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'proyectos';

    protected $fillable = [
        'programa_id', 'entidad_id', 'subsector_id', 'codigo', 'nombre', 'descripcion',
        'fecha_inicio', 'fecha_fin', 'presupuesto_aprobado', 'responsable_id', 'estado',
        'estado_administrativo', 'estado_proceso', 'usuario_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'presupuesto_aprobado' => 'decimal:2',
    ];

    public function programa(): BelongsTo { return $this->belongsTo(Programa::class, 'programa_id'); }
    public function entidad(): BelongsTo { return $this->belongsTo(Entidad::class, 'entidad_id'); }
    public function subsector(): BelongsTo { return $this->belongsTo(Subsector::class, 'subsector_id'); }
    public function responsable(): BelongsTo { return $this->belongsTo(User::class, 'responsable_id'); }
    public function usuario(): BelongsTo { return $this->belongsTo(User::class, 'usuario_id'); }
    public function avances(): HasMany { return $this->hasMany(Avance::class); }
    public function presupuestos(): HasMany { return $this->hasMany(Presupuesto::class); }
}
