<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Empresa::insert([
            'nombre' => 'CAMAKA',
            'propietario' => 'CAMAKA',
            'ruc' => '10450375107',
            'porcentaje_impuesto' => '18',
            'abreviatura_impuesto' => 'IGV',
            'direccion' => 'Por Definir',
            'moneda_id' => 1
        ]);
    }
}
