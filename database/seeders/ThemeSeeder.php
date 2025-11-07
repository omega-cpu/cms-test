<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Theme;

class ThemeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $themes = [
            [
                'key' => 'noir-brown',
                'name' => 'Noir Brown',
                'primary_color' => '#000000',
                'secondary_color' => '#6B4423',
                'background_color' => '#FFFFFF',
                'text_color' => '#000000',
                'is_default' => true,
            ],
            [
                'key' => 'ocean',
                'name' => 'Ocean',
                'primary_color' => '#0077B6',
                'secondary_color' => '#00B4D8',
                'background_color' => '#CAF0F8',
                'text_color' => '#03045E',
            ],
            [
                'key' => 'forest',
                'name' => 'Forest',
                'primary_color' => '#2D6A4F',
                'secondary_color' => '#40916C',
                'background_color' => '#D8F3DC',
                'text_color' => '#081C15',
            ],
            [
                'key' => 'sunset',
                'name' => 'Sunset',
                'primary_color' => '#EF476F',
                'secondary_color' => '#FFD166',
                'background_color' => '#FFE8D6',
                'text_color' => '#073B4C',
            ],
            [
                'key' => 'slate',
                'name' => 'Slate',
                'primary_color' => '#1F2937',
                'secondary_color' => '#4B5563',
                'background_color' => '#F9FAFB',
                'text_color' => '#111827',
            ],
        ];

        foreach ($themes as $data) {
            Theme::updateOrCreate(
                ['key' => $data['key']],
                $data
            );
        }
    }
}
