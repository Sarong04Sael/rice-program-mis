<?php

namespace Database\Seeders;

use App\Models\InterventionItem;
use Illuminate\Database\Seeder;

class InterventionItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ["category" => "Seeds", "name" => "LP 2096"],
            ["category" => "Seeds", "name" => "SL19"],
            ["category" => "Seeds", "name" => "SL 8H"],
            ["category" => "Fertilizer", "name" => "Complete Fertilizer"],
            ["category" => "Fertilizer", "name" => "Urea"],
            ["category" => "Fertilizer", "name" => "Potash"],
            ["category" => "Machinery", "name" => "Rotary Composter"],
            ["category" => "Machinery", "name" => "Shredder Machine"],
            ["category" => "Training", "name" => "DA Training"],
        ];

        foreach ($items as $item) {
            InterventionItem::firstOrCreate(
                ["category" => $item["category"], "name" => $item["name"]],
                ["is_active" => true]
            );
        }
    }
}

