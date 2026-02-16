<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Slot;

class SlotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $slots = [
            [
                'capacity' => 10,
                'remaining' => 6,
            ],
            [
                'capacity' => 5,
                'remaining' => 1,
            ],
        ];
        foreach ($slots as $slot) {
            Slot::create($slot);
        }
    }
}
