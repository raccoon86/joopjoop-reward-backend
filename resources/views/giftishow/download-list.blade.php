<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>기프티쇼 엑셀 파일 다운로드</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen py-12 px-4">
    <div class="max-w-6xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-gray-800">기프티쇼 엑셀 파일 다운로드</h1>
                <a href="{{ route('giftishow.index') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition duration-300">
                    돌아가기
                </a>
            </div>
            
            @if(count($files) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr>
                                <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b">파일명</th>
                                <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b">크기</th>
                                <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b">생성일</th>
                                <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b">다운로드</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($files as $file)
                                <tr>
                                    <td class="py-4 px-4 text-sm text-gray-900">{{ $file['name'] }}</td>
                                    <td class="py-4 px-4 text-sm text-gray-500">{{ number_format($file['size'] / 1024, 2) }} KB</td>
                                    <td class="py-4 px-4 text-sm text-gray-500">{{ date('Y-m-d H:i:s', $file['created_at']) }}</td>
                                    <td class="py-4 px-4 text-sm">
                                        <a href="{{ $file['url'] }}" class="text-blue-600 hover:text-blue-900 font-medium" download>
                                            다운로드
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8">
                    <p class="text-gray-500">생성된 엑셀 파일이 없습니다.</p>
                    <p class="text-gray-400 mt-2">먼저 엑셀 파일을 생성해주세요.</p>
                </div>
            @endif
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold mb-4 text-gray-800">안내사항</h2>
            <ul class="list-disc pl-5 text-gray-600 space-y-2">
                <li>엑셀 파일은 백그라운드에서 생성되며, 생성이 완료되면 위 목록에 표시됩니다.</li>
                <li>파일 생성에는 데이터 양에 따라 몇 분이 소요될 수 있습니다.</li>
                <li>파일은 서버에 임시로 저장되며, 주기적으로 삭제될 수 있습니다.</li>
                <li>문제가 발생한 경우 관리자에게 문의해주세요.</li>
            </ul>
        </div>
    </div>
</body>
</html> 