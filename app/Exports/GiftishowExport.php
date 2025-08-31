<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Illuminate\Support\Collection;

class GiftishowExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithBatchInserts, WithChunkReading
{
    protected $goodsList;

    public function __construct(array $goodsList)
    {
        $this->goodsList = $goodsList;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return new Collection($this->goodsList);
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            '상품코드',
            '상품명',
            '브랜드명',
            '카테고리',
            '상품타입',
            '상품설명',
            '판매가',
            '할인가',
            '할인율',
            '교환처',
            '유효기간'
        ];
    }
    /**
     * @param mixed $row
     * @return array
     */
    public function map($row): array
    {
        return [
            $row['goodsCode'] ?? '',
            $row['goodsName'] ?? '',
            $row['brandName'] ?? '',
            $row['goodsTypeDtlNm'] ?? '',
            $row['goodsTypeNm'] ?? '',
            $row['content'] ?? '',
            $row['realPrice'] ?? 0,
            $row['discountPrice'] ?? 0,
            $row['discountRate'] ?? 0,
            $row['affiliate'] ?? '',
            $row['limitDay'] ?? 0,
        ];
    }

    /**
     * @return int
     */
    public function batchSize(): int
    {
        return 100;
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 100;
    }
}
