<?php

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array sendToDevice(string $token, string $title, string $body, array $data = [], array $options = [])
 * @method static array sendToMultipleDevices(array $tokens, string $title, string $body, array $data = [], array $options = [])
 * @method static array sendToTopic(string $topic, string $title, string $body, array $data = [], array $options = [])
 *
 * @see \App\Services\Fcm\FcmService
 */
class Fcm extends Facade
{
    /**
     * Facade에서 사용할 서비스 이름 반환
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return 'fcm';
    }
} 