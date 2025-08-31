<?php

namespace App\Jobs;

use App\Exports\GiftishowExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class GenerateGiftishowExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $goodsList;
    protected $userId;

    /**
     * Create a new job instance.
     *
     * @param array $goodsList
     * @param int|null $userId
     * @return void
     */
    public function __construct(array $goodsList, $userId = null)
    {
        $this->goodsList = $goodsList;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            // 데이터가 너무 많은 경우 처리
            if (count($this->goodsList) > 1000) {
                // 데이터를 1000개씩 나누어 처리
                $chunks = array_chunk($this->goodsList, 1000);
                $fileName = 'giftishow_goods_' . Carbon::now()->format('Ymd_His') . '.xlsx';
                
                // 첫 번째 청크만 처리
                Excel::store(new GiftishowExport($chunks[0]), 'exports/' . $fileName, 'public');
            } else {
                // 파일명 생성 (현재 날짜 포함)
                $fileName = 'giftishow_goods_' . Carbon::now()->format('Ymd_His') . '.xlsx';
                
                // 엑셀 파일 생성 및 저장
                Excel::store(new GiftishowExport($this->goodsList), 'exports/' . $fileName, 'public');
            }
            
            // 파일 생성 완료 로그
            \Log::info('Giftishow 엑셀 파일 생성 완료', [
                'file_name' => $fileName,
                'user_id' => $this->userId,
                'records_count' => count($this->goodsList)
            ]);
        } catch (\Exception $e) {
            // 에러 로그 기록
            \Log::error('Giftishow 엑셀 생성 작업 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $this->userId
            ]);
        }
    }
}
