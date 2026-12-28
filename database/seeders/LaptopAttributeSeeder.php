<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Database\Seeder;

class LaptopAttributeSeeder extends Seeder
{
    public function run(): void
    {
        $attributes = [
            [
                'name' => 'Processor',
                'slug' => 'processor',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => true,
                'sort_order' => 1,
                'values' => [
                    'Intel Core i5',
                    'Intel Core i7',
                    'Intel Core i9',
                    'AMD Ryzen 5',
                    'AMD Ryzen 7',
                    'AMD Ryzen 9',
                    'Apple M1 Pro',
                    'Apple M2',
                    'Apple M2 Pro',
                    'Apple M3',
                ],
            ],
            [
                'name' => 'RAM',
                'slug' => 'ram',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => true,
                'sort_order' => 2,
                'values' => [
                    '8 GB',
                    '16 GB',
                    '32 GB',
                    '64 GB',
                ],
            ],
            [
                'name' => 'Storage',
                'slug' => 'storage',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => true,
                'sort_order' => 3,
                'values' => [
                    '256 GB SSD',
                    '512 GB SSD',
                    '1 TB SSD',
                    '2 TB SSD',
                ],
            ],
            [
                'name' => 'Display Size',
                'slug' => 'display-size',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => false,
                'sort_order' => 4,
                'values' => [
                    '13.3"',
                    '14"',
                    '15.6"',
                    '17.3"',
                ],
            ],
            [
                'name' => 'Graphics',
                'slug' => 'graphics',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => false,
                'sort_order' => 5,
                'values' => [
                    'Integrated Graphics',
                    'NVIDIA RTX 4060',
                    'NVIDIA RTX 4070',
                    'NVIDIA RTX 4080',
                    'Apple GPU',
                ],
            ],
            [
                'name' => 'Operating System',
                'slug' => 'operating-system',
                'type' => 'select',
                'is_filterable' => true,
                'is_variant' => false,
                'sort_order' => 6,
                'values' => [
                    'Windows 11',
                    'macOS',
                    'Linux',
                    'No OS',
                ],
            ],
            [
                'name' => 'Screen Resolution',
                'slug' => 'screen-resolution',
                'type' => 'select',
                'is_filterable' => false,
                'is_variant' => false,
                'sort_order' => 7,
                'values' => [
                    'Full HD (1920 x 1080)',
                    'QHD (2560 x 1440)',
                    '4K UHD (3840 x 2160)',
                ],
            ],
            [
                'name' => 'Battery Life',
                'slug' => 'battery-life',
                'type' => 'text',
                'is_filterable' => false,
                'is_variant' => false,
                'sort_order' => 8,
                'values' => [],
            ],
            [
                'name' => 'Weight',
                'slug' => 'weight',
                'type' => 'text',
                'is_filterable' => false,
                'is_variant' => false,
                'sort_order' => 9,
                'values' => [],
            ],
        ];

        foreach ($attributes as $attrData) {
            $values = $attrData['values'];
            unset($attrData['values']);

            $attribute = Attribute::updateOrCreate(
                ['slug' => $attrData['slug']],
                $attrData
            );

            foreach ($values as $sortOrder => $value) {
                AttributeValue::updateOrCreate(
                    ['attribute_id' => $attribute->getKey(), 'value' => $value],
                    ['sort_order' => $sortOrder]
                );
            }
        }
    }
}
