<?php

namespace App\Utils;

class LogFormatter
{
    /**
     * 헤더 정보 포맷팅
     */
    public static function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $values) {
            $formatted[$key] = is_array($values) ? implode(', ', $values) : $values;
        }
        return $formatted;
    }

    /**
     * 로그 데이터 포맷팅
     */
    public static function formatLogData(array $data, int $depth = 1): string
    {
        $output = '';
        $indent = str_repeat('    ', $depth);
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $output .= "{$indent}{$key}:\n" . self::formatLogData($value, $depth + 1);
            } else {
                $output .= "{$indent}{$key}: {$value}\n";
            }
        }
        
        return $output;
    }
} 