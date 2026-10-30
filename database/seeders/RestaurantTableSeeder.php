<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class RestaurantTableSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            ['table_number' => '1',  'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '2',  'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '3',  'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '4',  'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '5',  'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '6',  'area_name' => 'Regular', 'seats' => 6],
            ['table_number' => '7',  'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '8',  'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '9',  'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '10', 'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '11', 'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '12', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '13', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '14', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '15', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '16', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '17', 'area_name' => 'Booth',   'seats' => 4],
            ['table_number' => '18', 'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '19', 'area_name' => 'Regular', 'seats' => 4],
            ['table_number' => '20', 'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '21', 'area_name' => 'Regular', 'seats' => 2],
            ['table_number' => '22', 'area_name' => 'Regular', 'seats' => 2],
        ];

        foreach ($tables as $table) {
            RestaurantTable::updateOrCreate(
                ['table_number' => $table['table_number']],
                [
                    'area_name' => $table['area_name'],
                    'seats' => $table['seats'],
                    'is_active' => true,
                ]
            );
        }
    }
}