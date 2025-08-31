<?php

namespace App\Utils;
use Carbon\Carbon;

class BirthZodiac
{
    public static function getAnimalZodiac(string $birthday): string
    {
        $birthday = Carbon::parse($birthday);
        $zodiac = 
        [
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/2.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/3.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/4.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/5.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/6.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/7.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/8.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/9.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/10.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/11.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/12.png",
        ];
        $year = $birthday->year;

        $index = ($year - 4) % 12; // 4는 쥐띠 시작 기준

        return $zodiac[$index];
    }
}
