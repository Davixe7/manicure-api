<?php

namespace Database\Seeders;

use App\Models\Design;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ManicureCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $servicesData = [
            [
                'name' => 'Manicure Rusa y Semipermanente',
                'description' => 'Limpieza profunda de cutícula, nivelación y esmaltado gel de larga duración.',
                'base_price' => 25.00,
                'duration_minutes' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Soft Gel Extensions',
                'description' => 'Extensiones ligeras con acabado natural y brillo espejo.',
                'base_price' => 38.00,
                'duration_minutes' => 90,
                'is_active' => true,
            ],
            [
                'name' => 'Esculpidas en Polygel / Acrílico',
                'description' => 'Estructura personalizada, largo a elección y acabado editorial.',
                'base_price' => 45.00,
                'duration_minutes' => 120,
                'is_active' => true,
            ],
        ];

        $services = collect($servicesData)->mapWithKeys(function (array $item) {
            $service = Service::updateOrCreate(
                ['name' => $item['name']],
                $item
            );

            return [$service->name => $service];
        });

        $categories = [
            [
                'category' => 'Minimalista',
                'service_id' => $services['Manicure Rusa y Semipermanente']->id,
                'base_price' => 30.00,
            ],
            [
                'category' => 'Novias',
                'service_id' => $services['Soft Gel Extensions']->id,
                'base_price' => 45.00,
            ],
            [
                'category' => 'Nail Art 3D',
                'service_id' => $services['Esculpidas en Polygel / Acrílico']->id,
                'base_price' => 55.00,
            ],
            [
                'category' => 'Acrílico',
                'service_id' => $services['Esculpidas en Polygel / Acrílico']->id,
                'base_price' => 50.00,
            ],
        ];

        $activeTitles = [];

        for ($i = 1; $i <= 160; $i++) {
            $preset = $categories[($i - 1) % count($categories)];
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $title = "Diseño Editorial {$number}";
            $activeTitles[] = $title;

            Design::updateOrCreate(
                ['title' => $title],
                [
                    'service_id' => $preset['service_id'],
                    'category' => $preset['category'],
                    'image_path' => "designs/{$i}.png",
                    'estimated_price' => $preset['base_price'] + (($i % 4) * 2),
                    'is_featured' => $i <= 12,
                ]
            );
        }

        Design::whereNotIn('title', $activeTitles)->delete();
    }
}
