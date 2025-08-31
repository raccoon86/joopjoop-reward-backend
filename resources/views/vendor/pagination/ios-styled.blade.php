@if ($paginator->hasPages())
    <nav role="navigation" aria-label="페이지 내비게이션">
        <ul class="pagination" style="display: flex; list-style: none; margin: 0; padding: 0; align-items: center; gap: 8px;">
            {{-- 이전 페이지 링크 --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-gray6); color: var(--ios-gray); font-size: 12px; border: none; cursor: default;">
                        <span class="sidebar-icon" style="font-size: 16px; margin: 0;">chevron_left</span>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-white); color: var(--ios-blue); font-size: 12px; border: 1px solid var(--ios-gray5); text-decoration: none; box-shadow: var(--ios-shadow-sm);">
                        <span class="sidebar-icon" style="font-size: 16px; margin: 0;">chevron_left</span>
                    </a>
                </li>
            @endif

            {{-- 페이지 번호 --}}
            @foreach ($elements as $element)
                {{-- "..." --}}
                @if (is_string($element))
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link" style="display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; color: var(--ios-gray); font-size: 12px; border: none;">{{ $element }}</span>
                    </li>
                @endif

                {{-- 배열 (페이지 링크) --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page">
                                <span class="page-link" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-blue); color: white; font-size: 12px; font-weight: 600; border: none;">{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $url }}" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-white); color: var(--ios-black); font-size: 12px; border: 1px solid var(--ios-gray5); text-decoration: none; box-shadow: var(--ios-shadow-sm);">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- 다음 페이지 링크 --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-white); color: var(--ios-blue); font-size: 12px; border: 1px solid var(--ios-gray5); text-decoration: none; box-shadow: var(--ios-shadow-sm);">
                        <span class="sidebar-icon" style="font-size: 16px; margin: 0;">chevron_right</span>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" style="display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background-color: var(--ios-gray6); color: var(--ios-gray); font-size: 12px; border: none; cursor: default;">
                        <span class="sidebar-icon" style="font-size: 16px; margin: 0;">chevron_right</span>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif 