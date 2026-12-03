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
                'name' => 'Rubber',
                'description' => 'Nivelación y refuerzo con base rubber.',
                'base_price' => 8.00,
                'duration_minutes' => 90,
                'is_active' => true,
            ],
            [
                'name' => 'Pedicures',
                'description' => 'Limpieza, exfoliación y esmaltado de pies.',
                'base_price' => 5.00,
                'duration_minutes' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Jelly tips',
                'description' => 'Extensiones traslúcidas tipo jelly con acabado brillante.',
                'base_price' => 10.00,
                'duration_minutes' => 120,
                'is_active' => true,
            ],
            [
                'name' => 'Uñas clásicas',
                'description' => 'Tips plásticos tradicionales con pega de uñas y acabado clásico.',
                'base_price' => 7.00,
                'duration_minutes' => 90,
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

        Service::whereNotIn('name', array_column($servicesData, 'name'))->update([
            'is_active' => false,
        ]);

        $categories = [
            [
                'category' => 'Minimalista',
                'service_id' => $services['Rubber']->id,
                'base_price' => 30.00,
            ],
            [
                'category' => 'Novias',
                'service_id' => $services['Jelly tips']->id,
                'base_price' => 45.00,
            ],
            [
                'category' => 'Nail Art 3D',
                'service_id' => $services['Jelly tips']->id,
                'base_price' => 55.00,
            ],
            [
                'category' => 'Acrílico',
                'service_id' => $services['Uñas clásicas']->id,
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
