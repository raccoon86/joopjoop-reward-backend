@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 22px;">{{ $survey->title }}</h3>
                    <a href="{{ route('survey-results.index') }}" class="btn btn-sm btn-outline-secondary">
                        <span class="sidebar-icon" style="margin-right: 4px; font-size: 18px;">arrow_back_ios</span>
                        목록으로
                    </a>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">설명</p>
                                    <p style="font-size: 16px;">{{ $survey->description }}</p>
                                </div>
                                <div class="mb-4">
                                    <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">기간</p>
                                    <p style="font-size: 16px;">
                                        {{ $survey->start_date ? $survey->start_date->format('Y.m.d') : '미정' }}
                                        ~
                                        {{ $survey->end_date ? $survey->end_date->format('Y.m.d') : '미정' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between mb-4">
                                    <div class="text-center" style="background-color: var(--ios-gray6); padding: 16px; border-radius: 12px; flex: 1; margin-right: 10px;">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">질문 수</p>
                                        <p style="font-size: 24px; font-weight: 600; color: var(--ios-blue);">{{ $survey->question_count }}</p>
                                    </div>
                                    <div class="text-center" style="background-color: var(--ios-gray6); padding: 16px; border-radius: 12px; flex: 1; margin-left: 10px;">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">참여자 수</p>
                                        <p style="font-size: 24px; font-weight: 600; color: var(--ios-blue);">{{ $participantCount }}</p>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-start">
                                    <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 0; margin-right: 10px;">상태:</p>
                                    @if ($survey->is_active)
                                        <span class="badge bg-success">활성</span>
                                    @else
                                        <span class="badge bg-secondary">비활성</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (count($questionResults) > 0)
        @foreach ($questionResults as $index => $result)
            <div class="row justify-content-center mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0" style="font-weight: 600;">질문 {{ $index + 1 }}. {{ $result['question']->question }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div style="margin-bottom: 16px;">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 10px;">응답 결과</p>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 50%;">옵션</th>
                                                        <th style="width: 15%;" class="text-center">응답 수</th>
                                                        <th style="width: 35%;">비율</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($result['optionResults'] as $optionResult)
                                                        <tr>
                                                            <td>{{ $optionResult['option']->option_text }}</td>
                                                            <td class="text-center">{{ $optionResult['count'] }}</td>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="progress" style="width: 100px; height: 8px; border-radius: 10px;">
                                                                        <div class="progress-bar" role="progressbar" style="width: {{ $optionResult['percentage'] }}%; background-color: var(--ios-blue);" aria-valuenow="{{ $optionResult['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                                    </div>
                                                                    <span class="ms-2" style="font-weight: 500;">{{ $optionResult['percentage'] }}%</span>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div style="background-color: var(--ios-white); border-radius: 12px; padding: 16px; height: 100%;">
                                        <canvas id="chart-{{ $result['question']->id }}" height="250"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @else
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="alert alert-info d-flex align-items-center">
                    <span class="sidebar-icon" style="margin-right: 10px; font-size: 24px;">info</span>
                    <div>이 설문조사에 대한 응답이 없습니다.</div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // iOS 스타일 차트 설정
        Chart.defaults.font.family = "'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Inter', sans-serif";
        Chart.defaults.font.size = 13;
        Chart.defaults.color = '#8E8E93';
        
        fetch('{{ route("survey-results.chart-data", $survey->id) }}')
            .then(response => response.json())
            .then(data => {
                data.chartData.forEach(question => {
                    const ctx = document.getElementById(`chart-${question.questionId}`).getContext('2d');
                    
                    // iOS 스타일 색상 팔레트
                    const iosColors = [
                        '#007AFF', // 파란색
                        '#5AC8FA', // 하늘색
                        '#34C759', // 녹색
                        '#FFCC00', // 노란색
                        '#FF9500', // 주황색
                        '#FF3B30', // 빨간색
                        '#AF52DE', // 보라색
                        '#FF2D55'  // 분홍색
                    ];
                    
                    // 데이터 길이에 맞는 색상 배열 생성
                    const colors = question.labels.map((_, idx) => iosColors[idx % iosColors.length]);
                    
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: question.labels,
                            datasets: [{
                                data: question.data,
                                backgroundColor: colors,
                                borderColor: '#FFFFFF',
                                borderWidth: 2,
                                borderRadius: 5,
                                hoverOffset: 5
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '60%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        usePointStyle: true,
                                        pointStyle: 'circle',
                                        font: {
                                            size: 13
                                        }
                                    }
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.7)',
                                    titleFont: {
                                        size: 14,
                                        weight: 'bold'
                                    },
                                    bodyFont: {
                                        size: 13
                                    },
                                    cornerRadius: 8,
                                    padding: 10,
                                    displayColors: true,
                                    callbacks: {
                                        label: function(context) {
                                            const label = context.label || '';
                                            const value = context.formattedValue;
                                            const dataset = context.dataset;
                                            const total = dataset.data.reduce((acc, data) => acc + data, 0);
                                            const percentage = Math.round((context.raw / total) * 100);
                                            return `${label}: ${value} (${percentage}%)`;
                                        }
                                    }
                                }
                            },
                            animation: {
                                animateScale: true,
                                animateRotate: true,
                                duration: 1000,
                                easing: 'easeOutCubic'
                            }
                        }
                    });
                });
            })
            .catch(error => console.error('Error loading chart data:', error));
    });
</script>
@endsection 