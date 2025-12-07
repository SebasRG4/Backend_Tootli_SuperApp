<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TagDineout;
use Illuminate\Support\Str;

class TagDineoutSeeder extends Seeder
{
    public function run()
    {
        $tags = [
            ['name' => 'Comida casera', 'category' => 'feature', 'description' => 'Platos preparados al estilo del hogar, con recetas tradicionales.'],
            ['name' => 'Vista panorámica', 'category' => 'feature', 'description' => 'Vistas amplias de la ciudad / paisaje desde el restaurante.'],
            ['name' => 'Estacionamiento propio', 'category' => 'feature', 'description' => 'Estacionamiento exclusivo para clientes.'],
            ['name' => 'WiFi gratis', 'category' => 'feature', 'description' => 'Conexión wifi gratuita para clientes.'],
            ['name' => 'Terraza', 'category' => 'feature', 'description' => 'Área al aire libre / terraza.'],
            ['name' => 'Pet-friendly', 'category' => 'accessibility', 'description' => 'Se permiten mascotas.'],
            ['name' => 'Música en vivo', 'category' => 'feature', 'description' => 'Presentaciones musicales en vivo.'],
            ['name' => 'Pago con tarjeta', 'category' => 'service', 'description' => 'Acepta pagos con tarjeta.'],
            ['name' => 'Reservaciones', 'category' => 'service', 'description' => 'Acepta reservaciones.'],
            ['name' => 'Acceso para discapacitados', 'category' => 'accessibility', 'description' => 'Instalaciones accesibles para personas con discapacidad.'],
            ['name' => 'Apto para niños', 'category' => 'feature', 'description' => 'Ambiente y servicios adecuados para niños.'],
        ];

        foreach ($tags as $t) {
            TagDineout::firstOrCreate(
                ['slug' => Str::slug($t['name'])],
                [
                    'name' => $t['name'],
                    'category' => $t['category'] ?? null,
                    'description' => $t['description'] ?? null
                ]
            );
        }
    }
}