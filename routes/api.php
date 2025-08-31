<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestController;
// 사용자 사이드 라우팅
require base_path('routes/api/user.php');

// 어드민 사이드 라우팅
require base_path('routes/api/admin.php');