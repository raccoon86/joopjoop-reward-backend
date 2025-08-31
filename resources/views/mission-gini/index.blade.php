@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header d-flex justify-content-between align-items-center bg-white border-0">
                    <h3>일자별 미션 수행 분포 분석 (10회 이상 미션 수행 유저 한정)</h3>
                    <div>
                        <form id="date-form" class="form-inline" method="get" action="{{ route('mission-gini.index') }}">
                            <div class="input-group">
                                <input type="date" name="date" id="date-selector" class="form-control" value="{{ $selectedDate }}" max="{{ date('Y-m-d') }}">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">조회</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <div class="d-flex align-items-start">
                            <div class="w-100">
                                <h5 class="alert-heading">{{ $selectedDate }} 날짜 기준 통계</h5>
                                <div class="row mt-3">
                                    <div class="col-md-3">
                                        <div class="card bg-light h-100">
                                            <div class="card-body py-3">
                                                <h6 class="mb-2"><strong>지니계수 (불평등 지수)</strong></h6>
                                                <h3 class="mb-0 text-primary">{{ $giniCoefficient }}</h3>
                                                <small class="d-block mt-2 text-muted">0은 완전 평등, 1은 완전 불평등 (0.4 이상은 상당한 불평등)</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-light h-100">
                                            <div class="card-body py-3">
                                                <h6 class="mb-2"><strong>전체 미션 수</strong></h6>
                                                <h3 class="mb-0">{{ number_format($totalMissions) }}</h3>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-light h-100">
                                            <div class="card-body py-3">
                                                <h6 class="mb-2"><strong>10회+ 유저</strong></h6>
                                                <h3 class="mb-0">{{ number_format($activeHighUsers) }}명</h3>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-light h-100">
                                            <div class="card-body py-3">
                                                <h6 class="mb-2"><strong>10회+ 미션 수</strong></h6>
                                                <h3 class="mb-0">{{ number_format($highUsersMissionTotal) }}회</h3>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    @if($activeHighUsers > 0)
                    <div class="row justify-content-center">
                        <div class="col-md-12 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">로렌츠 곡선 - 미션 수행량 불평등 분포 (지니계수: {{ $giniCoefficient }})</h5>
                                    <small class="text-muted">10회 이상 미션을 수행한 {{ $activeHighUsers }}명의 유저들에 대한 분석</small>
                                </div>
                                <div class="card-body d-flex justify-content-center align-items-center" style="min-height: 500px;">
                                    <div style="width: 100%; height: 100%;">
                                        <canvas id="lorenzCurveChart"></canvas>
                                    </div>
                                </div>
                                <div class="card-footer bg-white">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <p class="mb-1 font-weight-bold">이 로렌츠 곡선 차트는 무엇을 보여주나요?</p>
                                            <p class="small text-muted">
                                                이 로렌츠 곡선은 10회 이상 미션을 수행한 유저들 사이에서 미션 수행량이 얼마나 불평등하게 분포되어 있는지 보여줍니다.
                                                <strong>X축은 미션을 많이 수행한 상위 유저부터 적게 수행한 하위 유저 순으로 정렬된 유저의 비율</strong>을 나타내고,
                                                <strong>Y축은 이 유저들이 수행한 총 미션의 누적 비율</strong>을 보여줍니다.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>파란색 대각선</strong>은 모든 유저가 동일한 수의 미션을 수행하는 완전 평등 상태를 나타내며, 
                                                <strong>빨간색 곡선</strong>은 실제 미션 수행의 분포를 보여줍니다. 빨간색 곡선이 파란색 대각선에서 멀어질수록 
                                                미션 수행의 불평등도가 심해집니다.
                                            </p>
                                            <p class="small text-muted font-italic">
                                                * 이 분석에는 10회 이상 미션을 수행한 {{ $activeHighUsers }}명의 유저들이 수행한 
                                                {{ number_format($highUsersMissionTotal) }}회의 미션만 포함되었습니다.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="alert alert-warning">
                        <h5>선택한 날짜({{ $selectedDate }})에 10회 이상 미션을 수행한 유저가 없습니다.</h5>
                        <p>다른 날짜를 선택하거나, 데이터가 있는 날짜 중 하나를 선택해주세요.</p>
                        @if(count($availableDates) > 0)
                        <div class="mt-3">
                            <h6>최근 데이터가 있는 날짜:</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($availableDates as $availableDate)
                                <a href="{{ route('mission-gini.index', ['date' => $availableDate]) }}" class="btn btn-sm btn-outline-primary mr-2 mb-2">
                                    {{ $availableDate }}
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 날짜 선택 기능
        const dateSelector = document.getElementById('date-selector');
        dateSelector.addEventListener('change', function() {
            document.getElementById('date-form').submit();
        });
        
        @if($activeHighUsers > 0)
        // 테마 색상 설정
        const themeColors = {
            primary: 'rgba(54, 162, 235, 1)',
            secondary: 'rgba(255, 99, 132, 1)',
            equalityLine: 'rgba(54, 162, 235, 1)',
            lorenzCurve: 'rgba(255, 99, 132, 1)',
            lorenzFill: 'rgba(255, 99, 132, 0.1)'
        };
        
        // 로렌츠 곡선 차트
        const lorenzCtx = document.getElementById('lorenzCurveChart').getContext('2d');
        
        const lorenzCurveChart = new Chart(lorenzCtx, {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: '완전 평등선',
                        data: {!! json_encode($perfectEqualityData) !!},
                        borderColor: themeColors.equalityLine,
                        borderWidth: 3,
                        fill: false,
                        tension: 0,
                        pointRadius: 0,
                        parsing: {
                            xAxisKey: 'population_share',
                            yAxisKey: 'mission_share'
                        }
                    },
                    {
                        label: '실제 미션 분포',
                        data: {!! json_encode($lorenzCurveData) !!},
                        borderColor: themeColors.lorenzCurve,
                        borderWidth: 3,
                        pointRadius: 0,
                        fill: {
                            target: 'origin',
                            above: themeColors.lorenzFill
                        },
                        tension: 0.1,
                        parsing: {
                            xAxisKey: 'population_share',
                            yAxisKey: 'mission_share'
                        }
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            padding: 20,
                            boxWidth: 15,
                            font: {
                                size: 14,
                                weight: 'bold'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 13 },
                        padding: 15,
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: (${context.raw.population_share.toFixed(1)}%, ${context.raw.mission_share.toFixed(1)}%)`;
                            },
                            title: function(tooltipItems) {
                                return '유저 및 미션 비율';
                            },
                            afterLabel: function(context) {
                                if (context.dataset.label.includes('실제 미션')) {
                                    const giniCoefficient = {{ $giniCoefficient }};
                                    return `\n지니계수: ${giniCoefficient}`;
                                }
                                return null;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: '유저 비율 (%) - 미션을 많이 수행한 순서',
                            font: {
                                size: 14,
                                weight: 'bold'
                            },
                            padding: {top: 10, bottom: 10}
                        },
                        min: 0,
                        max: 100,
                        ticks: {
                            font: {
                                size: 12
                            },
                            padding: 8,
                            callback: function(value) {
                                return value + '%';
                            }
                        },
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: '미션 수행 누적 비율 (%)',
                            font: {
                                size: 14,
                                weight: 'bold'
                            },
                            padding: {top: 0, bottom: 10}
                        },
                        min: 0,
                        max: 100,
                        ticks: {
                            font: {
                                size: 12
                            },
                            padding: 8,
                            callback: function(value) {
                                return value + '%';
                            }
                        },
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });
        @endif
    });
</script>
@endsection 