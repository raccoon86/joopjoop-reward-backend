@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h1 class="h4 mb-0">{{ __('기프티쇼 상품 목록 다운로드') }}</h1>
                </div>
                
                <div class="card-body">
                    <div class="text-center mb-8">
                        <p class="text-secondary mb-6">
                            {{ __('기프티쇼 API에서 상품 목록을 가져와 엑셀 파일로 다운로드합니다.') }}
                        </p>
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex align-items-center mb-4">
                                            <div class="icon-wrapper me-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                            </div>
                                            <div>
                                                <h2 class="h5 mb-1">{{ __('GET 방식 다운로드') }}</h2>
                                                <p class="text-secondary mb-0">{{ __('GET 요청으로 데이터를 가져옵니다.') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-auto">
                                            <a href="{{ route('giftishow.export') }}" class="btn btn-primary w-100">
                                                {{ __('다운로드') }}
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex align-items-center mb-4">
                                            <div class="icon-wrapper me-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                            </div>
                                            <div>
                                                <h2 class="h5 mb-1">{{ __('POST 방식 다운로드') }}</h2>
                                                <p class="text-secondary mb-0">{{ __('POST 요청으로 데이터를 가져옵니다.') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-auto">
                                            <form action="{{ route('giftishow.export') }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-primary w-100">
                                                    {{ __('다운로드') }}
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                        <polyline points="7 10 12 15 17 10"></polyline>
                                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <a href="{{ route('giftishow.download-list') }}" class="btn btn-outline-primary">
                                {{ __('생성된 파일 목록 보기') }}
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                                    <path d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                    
                    <div class="mt-8">
                        <div class="card bg-light border-0">
                            <div class="card-body">
                                <h5 class="mb-4">{{ __('다운로드 파일 포함 정보') }}</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <ul class="list-unstyled mb-0">
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('상품코드') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('상품명') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('브랜드명') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('판매가') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('할인가') }}
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <ul class="list-unstyled mb-0">
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('할인율') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('유효기간') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('카테고리') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('상품타입') }}
                                            </li>
                                            <li class="mb-2 d-flex align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                {{ __('이미지URL') }}
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="card bg-light border-0">
                            <div class="card-body">
                                <h5 class="mb-4">{{ __('안내사항') }}</h5>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3 d-flex align-items-start">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2 mt-1">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="16" x2="12" y2="12"></line>
                                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                        </svg>
                                        <span>{{ __('엑셀 파일은 백그라운드에서 생성되며, 생성이 완료되면 파일 목록에서 다운로드할 수 있습니다.') }}</span>
                                    </li>
                                    <li class="mb-3 d-flex align-items-start">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary me-2 mt-1">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="16" x2="12" y2="12"></line>
                                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                        </svg>
                                        <span>{{ __('데이터 양에 따라 파일 생성에 시간이 소요될 수 있습니다.') }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.icon-wrapper {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background-color: var(--apple-gray);
}

.btn svg {
    transition: transform 0.2s ease;
}

.btn:hover svg {
    transform: translateX(4px);
}

.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: var(--apple-shadow);
}

.bg-light {
    background-color: var(--apple-gray) !important;
}

.list-unstyled li {
    color: var(--apple-text-secondary);
}

.mt-8 {
    margin-top: 3rem;
}

.mb-8 {
    margin-bottom: 3rem;
}

.mt-6 {
    margin-top: 2rem;
}

.mb-6 {
    margin-bottom: 2rem;
}
</style>
@endsection 