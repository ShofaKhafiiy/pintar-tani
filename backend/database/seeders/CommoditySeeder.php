<?php

namespace Database\Seeders;

use App\Models\Commodity;
use Illuminate\Database\Seeder;

class CommoditySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'name' => 'Cabai Rawit Iris',
                'target_rh' => 12.0,
                'max_temp' => 55.0,
                'target_shrinkage_pct' => 75.0,
                'default_prep_method' => 'Iris',
                'notes' => 'Belah/iris agar kulit berlilin tidak menahan uap. Sebar satu lapis.',
            ],
            [
                'name' => 'Cabai Rawit Utuh',
                'target_rh' => 12.0,
                'max_temp' => 50.0,
                'target_shrinkage_pct' => 70.0,
                'default_prep_method' => 'Utuh',
                'notes' => 'Pengeringan lebih lama; perhatikan risiko jamur bila RH dalam tinggi.',
            ],
            [
                'name' => 'Gabah Padi',
                'target_rh' => 14.0,
                'max_temp' => 43.0,
                'target_shrinkage_pct' => 20.0,
                'default_prep_method' => 'Utuh',
                'notes' => 'Suhu dijaga rendah agar mutu giling terjaga.',
            ],
            [
                'name' => 'Biji Kopi',
                'target_rh' => 12.0,
                'max_temp' => 45.0,
                'target_shrinkage_pct' => 55.0,
                'default_prep_method' => 'Utuh',
                'notes' => 'Keringkan perlahan untuk menjaga aroma.',
            ],
            [
                'name' => 'Jahe Iris',
                'target_rh' => 10.0,
                'max_temp' => 55.0,
                'target_shrinkage_pct' => 85.0,
                'default_prep_method' => 'Iris',
                'notes' => 'Iris tipis merata agar susut seragam.',
            ],
        ];

        foreach ($items as $item) {
            Commodity::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
