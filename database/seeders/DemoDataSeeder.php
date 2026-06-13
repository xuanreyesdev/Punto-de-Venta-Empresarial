<?php

namespace Database\Seeders;

use App\Enums\TipoTransaccionEnum;
use App\Models\Caracteristica;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Inventario;
use App\Models\Kardex;
use App\Models\Marca;
use App\Models\Persona;
use App\Models\Presentacione;
use App\Models\Producto;
use App\Models\Proveedore;
use App\Models\Ubicacione;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->crearDocumentosBase();

            $ubicacion = $this->crearUbicacion('ALMACÉN PRINCIPAL');

            $categorias = [
                'aceites' => $this->crearCategoria('ACEITES Y LUBRICANTES'),
                'frenos' => $this->crearCategoria('SISTEMA DE FRENOS'),
                'filtros' => $this->crearCategoria('FILTROS'),
                'baterias' => $this->crearCategoria('BATERÍAS'),
                'limpieza' => $this->crearCategoria('LIMPIEZA AUTOMOTRIZ'),
            ];

            $marcas = [
                'castrol' => $this->crearMarca('CASTROL'),
                'frenosa' => $this->crearMarca('FRENOSA'),
                'bosch' => $this->crearMarca('BOSCH'),
                'record' => $this->crearMarca('RECORD'),
                'vistony' => $this->crearMarca('VISTONY'),
                'generico' => $this->crearMarca('GENÉRICO'),
            ];

            $presentaciones = [
                'unidad' => $this->crearPresentacion('UNIDAD', 'UND'),
                'litro' => $this->crearPresentacion('LITRO', 'LT'),
                'galon' => $this->crearPresentacion('GALÓN', 'GL'),
                'kit' => $this->crearPresentacion('KIT', 'KIT'),
                'frasco' => $this->crearPresentacion('FRASCO', 'FCO'),
            ];

            $this->crearClientes();
            $this->crearProveedores();

            $productos = [
                [
                    'codigo' => '7750001000011',
                    'nombre' => 'ACEITE MOTOR 20W50 CASTROL',
                    'descripcion' => 'Aceite mineral para motor 20W50.',
                    'precio' => 32.00,
                    'costo' => 22.00,
                    'stock' => 30,
                    'min' => 5,
                    'max' => 80,
                    'categoria' => $categorias['aceites'],
                    'marca' => $marcas['castrol'],
                    'presentacion' => $presentaciones['litro'],
                ],
                [
                    'codigo' => '7750001000028',
                    'nombre' => 'ACEITE MOTOR 15W40 VISTONY',
                    'descripcion' => 'Aceite multigrado para motor.',
                    'precio' => 28.00,
                    'costo' => 19.00,
                    'stock' => 25,
                    'min' => 5,
                    'max' => 70,
                    'categoria' => $categorias['aceites'],
                    'marca' => $marcas['vistony'],
                    'presentacion' => $presentaciones['litro'],
                ],
                [
                    'codigo' => '7750001000035',
                    'nombre' => 'LÍQUIDO DE FRENO DOT 3',
                    'descripcion' => 'Líquido de freno hidráulico DOT 3.',
                    'precio' => 18.00,
                    'costo' => 10.00,
                    'stock' => 40,
                    'min' => 8,
                    'max' => 100,
                    'categoria' => $categorias['frenos'],
                    'marca' => $marcas['frenosa'],
                    'presentacion' => $presentaciones['frasco'],
                ],
                [
                    'codigo' => '7750001000042',
                    'nombre' => 'LÍQUIDO DE FRENO DOT 4',
                    'descripcion' => 'Líquido de freno alto rendimiento DOT 4.',
                    'precio' => 24.00,
                    'costo' => 14.50,
                    'stock' => 35,
                    'min' => 8,
                    'max' => 90,
                    'categoria' => $categorias['frenos'],
                    'marca' => $marcas['frenosa'],
                    'presentacion' => $presentaciones['frasco'],
                ],
                [
                    'codigo' => '7750001000059',
                    'nombre' => 'PASTILLAS DE FRENO DELANTERAS',
                    'descripcion' => 'Juego de pastillas delanteras.',
                    'precio' => 95.00,
                    'costo' => 65.00,
                    'stock' => 15,
                    'min' => 3,
                    'max' => 40,
                    'categoria' => $categorias['frenos'],
                    'marca' => $marcas['frenosa'],
                    'presentacion' => $presentaciones['kit'],
                ],
                [
                    'codigo' => '7750001000066',
                    'nombre' => 'FILTRO DE ACEITE BOSCH',
                    'descripcion' => 'Filtro de aceite para motor.',
                    'precio' => 26.00,
                    'costo' => 16.00,
                    'stock' => 20,
                    'min' => 5,
                    'max' => 60,
                    'categoria' => $categorias['filtros'],
                    'marca' => $marcas['bosch'],
                    'presentacion' => $presentaciones['unidad'],
                ],
                [
                    'codigo' => '7750001000073',
                    'nombre' => 'FILTRO DE AIRE BOSCH',
                    'descripcion' => 'Filtro de aire automotriz.',
                    'precio' => 38.00,
                    'costo' => 25.00,
                    'stock' => 18,
                    'min' => 4,
                    'max' => 50,
                    'categoria' => $categorias['filtros'],
                    'marca' => $marcas['bosch'],
                    'presentacion' => $presentaciones['unidad'],
                ],
                [
                    'codigo' => '7750001000080',
                    'nombre' => 'BATERÍA 12V 13 PLACAS',
                    'descripcion' => 'Batería automotriz de 13 placas.',
                    'precio' => 320.00,
                    'costo' => 250.00,
                    'stock' => 8,
                    'min' => 2,
                    'max' => 20,
                    'categoria' => $categorias['baterias'],
                    'marca' => $marcas['record'],
                    'presentacion' => $presentaciones['unidad'],
                ],
                [
                    'codigo' => '7750001000097',
                    'nombre' => 'REFRIGERANTE VERDE 1 GALÓN',
                    'descripcion' => 'Refrigerante verde para motor.',
                    'precio' => 35.00,
                    'costo' => 22.50,
                    'stock' => 22,
                    'min' => 5,
                    'max' => 60,
                    'categoria' => $categorias['aceites'],
                    'marca' => $marcas['generico'],
                    'presentacion' => $presentaciones['galon'],
                ],
                [
                    'codigo' => '7750001000103',
                    'nombre' => 'SHAMPOO AUTOMOTRIZ 1L',
                    'descripcion' => 'Shampoo concentrado para lavado automotriz.',
                    'precio' => 21.00,
                    'costo' => 11.00,
                    'stock' => 30,
                    'min' => 6,
                    'max' => 80,
                    'categoria' => $categorias['limpieza'],
                    'marca' => $marcas['generico'],
                    'presentacion' => $presentaciones['litro'],
                ],
            ];

            foreach ($productos as $data) {
                $producto = Producto::updateOrCreate(
                    ['codigo' => $data['codigo']],
                    [
                        'nombre' => $data['nombre'],
                        'descripcion' => $data['descripcion'],
                        'precio' => $data['precio'],
                        'estado' => 1,
                        'img_path' => null,
                        'categoria_id' => $data['categoria']->id,
                        'marca_id' => $data['marca']->id,
                        'presentacione_id' => $data['presentacion']->id,
                    ]
                );

                Inventario::updateOrCreate(
                    ['producto_id' => $producto->id],
                    [
                        'ubicacione_id' => $ubicacion->id,
                        'cantidad' => $data['stock'],
                        'cantidad_minima' => $data['min'],
                        'cantidad_maxima' => $data['max'],
                        'fecha_vencimiento' => now()->addYear()->toDateString(),
                    ]
                );

                Kardex::where('producto_id', $producto->id)->delete();

                Kardex::create([
                    'producto_id' => $producto->id,
                    'tipo_transaccion' => TipoTransaccionEnum::Apertura,
                    'descripcion_transaccion' => 'Apertura de inventario inicial de prueba',
                    'entrada' => $data['stock'],
                    'salida' => null,
                    'saldo' => $data['stock'],
                    'costo_unitario' => $data['costo'],
                ]);
            }

            $this->crearCajaAbierta();
        });
    }

    private function crearDocumentosBase(): void
    {
        Documento::firstOrCreate(['nombre' => 'DNI']);
        Documento::firstOrCreate(['nombre' => 'RUC']);
    }

    private function crearUbicacion(string $nombre): Ubicacione
    {
        return Ubicacione::firstOrCreate(['nombre' => $nombre]);
    }

    private function crearCategoria(string $nombre): Categoria
    {
        $caracteristica = Caracteristica::firstOrCreate(
            ['nombre' => $nombre],
            [
                'descripcion' => 'Categoría de prueba',
                'estado' => 1,
            ]
        );

        return Categoria::firstOrCreate([
            'caracteristica_id' => $caracteristica->id,
        ]);
    }

    private function crearMarca(string $nombre): Marca
    {
        $caracteristica = Caracteristica::firstOrCreate(
            ['nombre' => $nombre],
            [
                'descripcion' => 'Marca de prueba',
                'estado' => 1,
            ]
        );

        return Marca::firstOrCreate([
            'caracteristica_id' => $caracteristica->id,
        ]);
    }

    private function crearPresentacion(string $nombre, string $sigla): Presentacione
    {
        $caracteristica = Caracteristica::firstOrCreate(
            ['nombre' => $nombre],
            [
                'descripcion' => 'Presentación de prueba',
                'estado' => 1,
            ]
        );

        return Presentacione::firstOrCreate(
            ['caracteristica_id' => $caracteristica->id],
            ['sigla' => $sigla]
        );
    }

    private function crearClientes(): void
    {
        $dni = Documento::where('nombre', 'DNI')->first();
        $ruc = Documento::where('nombre', 'RUC')->first();

        $clientes = [
            [
                'razon_social' => 'JUAN RICHARD REYES SANTIAGO',
                'direccion' => 'Huancayo',
                'telefono' => '999111222',
                'tipo' => 'NATURAL',
                'email' => 'juan.reyes@example.com',
                'documento_id' => $dni->id,
                'numero_documento' => '45678912',
            ],
            [
                'razon_social' => 'CARLOS POMA HURTADO',
                'direccion' => 'El Tambo',
                'telefono' => '999333444',
                'tipo' => 'NATURAL',
                'email' => 'carlos.poma@example.com',
                'documento_id' => $dni->id,
                'numero_documento' => '41234567',
            ],
            [
                'razon_social' => 'TRANSPORTES ANDINOS SAC',
                'direccion' => 'Av. Ferrocarril 123',
                'telefono' => '064123456',
                'tipo' => 'JURIDICA',
                'email' => 'compras@transportesandinos.test',
                'documento_id' => $ruc->id,
                'numero_documento' => '20600011122',
            ],
        ];

        foreach ($clientes as $data) {
            $persona = Persona::updateOrCreate(
                ['numero_documento' => $data['numero_documento']],
                [
                    'razon_social' => $data['razon_social'],
                    'direccion' => $data['direccion'],
                    'telefono' => $data['telefono'],
                    'tipo' => $data['tipo'],
                    'email' => $data['email'],
                    'estado' => 1,
                    'documento_id' => $data['documento_id'],
                ]
            );

            Cliente::firstOrCreate(['persona_id' => $persona->id]);
        }
    }

    private function crearProveedores(): void
    {
        $ruc = Documento::where('nombre', 'RUC')->first();

        $proveedores = [
            [
                'razon_social' => 'DISTRIBUIDORA AUTOMOTRIZ DEL CENTRO SAC',
                'direccion' => 'Av. Mariscal Castilla 450',
                'telefono' => '064555111',
                'tipo' => 'JURIDICA',
                'email' => 'ventas@autocentro.test',
                'documento_id' => $ruc->id,
                'numero_documento' => '20601020304',
            ],
            [
                'razon_social' => 'REPUESTOS Y LUBRICANTES PERÚ SAC',
                'direccion' => 'Jr. Ica 321',
                'telefono' => '064555222',
                'tipo' => 'JURIDICA',
                'email' => 'contacto@repuestosperu.test',
                'documento_id' => $ruc->id,
                'numero_documento' => '20604050607',
            ],
        ];

        foreach ($proveedores as $data) {
            $persona = Persona::updateOrCreate(
                ['numero_documento' => $data['numero_documento']],
                [
                    'razon_social' => $data['razon_social'],
                    'direccion' => $data['direccion'],
                    'telefono' => $data['telefono'],
                    'tipo' => $data['tipo'],
                    'email' => $data['email'],
                    'estado' => 1,
                    'documento_id' => $data['documento_id'],
                ]
            );

            Proveedore::firstOrCreate(['persona_id' => $persona->id]);
        }
    }

    private function crearCajaAbierta(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->first();

        if (!$admin) {
            return;
        }

        DB::table('cajas')->updateOrInsert(
            [
                'user_id' => $admin->id,
                'estado' => 1,
            ],
            [
                'nombre' => 'Caja de ' . $admin->name,
                'fecha_hora_apertura' => now(),
                'fecha_hora_cierre' => null,
                'saldo_inicial' => 200.00,
                'saldo_final' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}