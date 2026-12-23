<?php

namespace App\Console\Commands;

use App\Services\DemoCatalogSeeder;
use Illuminate\Console\Command;

class SeedDemoCatalog extends Command
{
    protected $signature='demo:catalog {--days=30 : Số ngày lịch mẫu (1-60)} {--start= : Ngày bắt đầu YYYY-MM-DD, mặc định hôm nay theo lịch trình diễn/local} {--dry-run : Chỉ hiển thị kế hoạch, không ghi database}';
    protected $description='Bổ sung địa phương, điểm đón/trả, tuyến, lịch và ghế mẫu vào database chung, không xóa hay ghi đè dữ liệu cũ.';
    public function handle(DemoCatalogSeeder $seeder): int
    {
        try{
            $days=filter_var($this->option('days'),FILTER_VALIDATE_INT);if($days===false)throw new \InvalidArgumentException('Số ngày không hợp lệ.');
            $plan=$seeder->plan($days);
            $this->table(['Loại','Tuyến hai chiều','Tuyến có hướng','Chuyến'],collect($plan['counts'])->map(fn($c,$mode)=>[$mode,$c['pairs'],$c['routes'],$c['trips']])->values()->all());
            $this->line($plan['places'].' địa phương; tổng '.$plan['trips'].' chuyến trong '.$days.' ngày. Lịch và giá mô phỏng.');
            if($this->option('dry-run'))return self::SUCCESS;
            $result=$seeder->seed($days,$this->option('start'),null,'SMP',fn($done,$total,$route)=>$this->line("[$done/$total] $route"));
            $this->info(json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));return self::SUCCESS;
        }catch(\Throwable $error){$this->error($error->getMessage());return self::FAILURE;}
    }
}
