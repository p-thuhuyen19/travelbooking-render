<?php

namespace Database\Seeders;

use App\Services\DemoCatalogSeeder;
use Illuminate\Database\Seeder;

class TravelCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $result=app(DemoCatalogSeeder::class)->seed(30,null,null,'SMP',function($done,$total,$route){$this->command?->line("[$done/$total] $route");});
        $this->command?->info(json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
    }
}
