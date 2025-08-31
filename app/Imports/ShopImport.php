<?php

namespace App\Imports;

use App\Models\Shop;
use App\Models\ShopContract;
use App\Models\Keyword;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;

class ShopImport implements ToModel, WithStartRow
{
    public function startRow(): int
    {
        return 5;
    }

    public function model(array $row)
    {
        if ($row[0] !== null) {

            $placeUrl = $row[4];
            $placeId = explode('/', $placeUrl)[4];
            $shopType = explode('/', $placeUrl)[3];
            $shopTypeId = $shopType === 'restaurant' ? 1 : 2;

            \Log::info('ShopImport 데이터 처리 시작', [
                'shop_name' => $row[0],
                'place_url' => $placeUrl,
                'place_id' => $placeId,
                'shop_type' => $shopType,
                'shop_type_id' => $shopTypeId
            ]);

            $shop = Shop::where('name', $row[0])->first();
            if (!$shop) {
                \Log::info('ShopImport 새 가맹점 생성', ['name' => $row[0]]);
                $shop = Shop::create([
                    'name' => $row[0],
                    'shop_type_id' => $shopTypeId,
                    'address' => $row[1],
                    'phone_number' => $row[2],
                    'place_id' => $placeId,
                    'place_url' => $placeUrl,
                    'attraction' => $row[3],
                    'is_active' => 1,
                ]);
            } else {
                \Log::info('ShopImport 기존 가맹점 발견', ['shop_id' => $shop->id, 'name' => $shop->name]);
            }
            
            info('ShopImport 가맹점 ID', ['shop_id' => $shop->id]);
            $contract = ShopContract::where('shop_id', $shop->id)->first();
            if (!$contract) {
                \Log::info('ShopImport 새 계약 생성', ['shop_id' => $shop->id]);
                ShopContract::create([
                    'shop_id' => $shop->id,
                    'visit_mission' => 1000,
                    'place_mission' => 1000,
                    'visit_mission_reward' => 5,
                    'place_mission_reward' => 10,
                    'contract_start_date' => now(),
                    'contract_end_date' => now()->addYears(1),
                    'status' => ShopContract::STATUS_ACTIVE,
                ]);
            } else {
                \Log::info('ShopImport 기존 계약 업데이트', ['contract_id' => $contract->id, 'shop_id' => $shop->id]);
                $contract->update([
                    'visit_mission' => 1000,
                    'place_mission' => 1000,
                    'visit_mission_reward' => 5,
                    'place_mission_reward' => 10,
                    'status' => ShopContract::STATUS_ACTIVE,
                ]);
            }

            $keywords = explode('/', $row[5]);
            \Log::info('ShopImport 키워드 처리', ['shop_id' => $shop->id, 'keywords_count' => count($keywords)]);
            foreach ($keywords as $keyword) {
                $name = trim($keyword);
                $shopKeyword = Keyword::where([['name', $name], ['shop_id', $shop->id]])->first();
                if (!$shopKeyword) {
                    \Log::info('ShopImport 새 키워드 생성', ['shop_id' => $shop->id, 'keyword' => $name]);
                    Keyword::create([
                        'shop_id' => $shop->id,
                        'name' => $name,
                        'is_active' => 1,
                        'is_visit_mission' => 1,
                        'is_phone' => 1,
                        'is_attraction' => 1,
                    ]);
                } else {
                    \Log::info('ShopImport 기존 키워드 업데이트', ['keyword_id' => $shopKeyword->id, 'keyword' => $name]);
                    $shopKeyword->update([
                        'is_active' => 1,
                        'is_visit_mission' => 1,
                        'is_phone' => 1,
                        'is_attraction' => 1,
                    ]);
                }
            }
            \Log::info('ShopImport 모델 생성 완료', ['shop_id' => $shop->id, 'shop_name' => $shop->name]);

            return $shop;
        }
    }
}
