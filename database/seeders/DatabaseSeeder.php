<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PlatformRoleSeeder::class, SaudiLocationsSeeder::class]);

        $products = [
            ['Premium A4 Copy Paper', 'Office supplies', 'LW-PAP-001', 'Crisp, reliable printing for everyday ideas.', 2450, '500 sheets · 80 gsm', 'paper', '#F0F2EC'],
            ['Signature Coffee Blend', 'Pantry & groceries', 'LW-COF-002', 'A balanced medium roast for better coffee breaks.', 6900, '1 kg · Whole beans', 'coffee', '#F5F0E7'],
            ['Multi-Surface Cleaner', 'Cleaning essentials', 'LW-CLN-003', 'A fresh start for desks, counters, and shared spaces.', 1850, '750 ml · Fresh scent', 'cleaner', '#EDF2EA'],
            ['Everyday Ballpoint Pens', 'Office supplies', 'LW-PEN-004', 'Smooth, dependable writing, from notes to new plans.', 1400, 'Box of 12 · Black ink', 'pens', '#F3F0E9'],
            ['Wireless Desktop Keyboard', 'Technology', 'LW-KEY-005', 'A quiet, comfortable keyboard for focused work.', 12900, '1 unit · Wireless USB', 'keyboard', '#EEF1F3'],
            ['Still Mineral Water', 'Pantry & groceries', 'LW-WAT-006', 'Refresh your meetings and keep your team hydrated.', 1950, '24 × 330 ml bottles', 'water', '#EDF3F2'],
            ['Soft Facial Tissues', 'Cleaning essentials', 'LW-TIS-007', 'Everyday comfort for desks and meeting rooms.', 2250, 'Pack of 6 · 200 sheets each', 'tissue', '#F1F1E9'],
            ['Hardcover Work Notebook', 'Office supplies', 'LW-NOT-008', 'A little space for your next big idea.', 2800, 'A5 · 192 ruled pages', 'notebook', '#EAF0E8'],
            ['Office Laptop Stand', 'Technology', 'LW-TEC-009', 'Bring a little more comfort to your workday.', 8900, '1 unit · Adjustable aluminum', 'laptop', '#F0F1ED'],
        ];
        foreach ($products as [$name,$category,$sku,$description,$price,$unit,$illustration,$color]) {
            Product::updateOrCreate(['sku' => $sku], compact('name', 'category', 'description', 'price', 'unit', 'illustration', 'color'));
        }
    }
}
