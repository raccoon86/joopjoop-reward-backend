@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 22px;">설문조사 결과</h3>
                </div>
                <div class="card-body">
                    @if ($surveys->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 25%;">제목</th>
                                        <th style="width: 30%;">설명</th>
                                        <th style="width: 10%;" class="text-center">질문 수</th>
                                        <th style="width: 15%;">조사 기간</th>
                                        <th style="width: 10%;" class="text-center">상태</th>
                                        <th style="width: 10%;" class="text-center">결과보기</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($surveys as $survey)
                                        <tr>
                                            <td style="font-weight: 500; color: var(--ios-black);">{{ $survey->title }}</td>
                                            <td>{{ Str::limit($survey->description, 50) }}</td>
                                            <td class="text-center" style="font-weight: 500; color: var(--ios-blue);">{{ $survey->question_count }}</td>
                                            <td>
                                                <div style="font-size: 14px;">
                                                    {{ $survey->start_date ? $survey->start_date->format('Y.m.d') : '미정' }}
                                                    @if($survey->start_date && $survey->end_date)
                                                        <span style="color: var(--ios-gray);">~</span>
                                                    @endif
                                                    <br>
                                                    {{ $survey->end_date ? $survey->end_date->format('Y.m.d') : '미정' }}
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if ($survey->is_active)
                                                    <span class="badge bg-success">활성</span>
                                                @else
                                                    <span class="badge bg-secondary">비활성</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('survey-results.show', $survey->id) }}" class="btn btn-sm btn-primary" style="padding: 6px 12px; border-radius: 20px;">
                                                    <span class="sidebar-icon" style="margin-right: 2px; font-size: 16px;">visibility</span>
                                                    보기
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info d-flex align-items-center">
                            <span class="sidebar-icon" style="margin-right: 10px; font-size: 24px;">info</span>
                            <div>등록된 설문조사가 없습니다.</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 