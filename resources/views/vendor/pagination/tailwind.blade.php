@if ($paginator->hasPages())
    <style>
        .erp-pagination {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: .38rem;
            justify-content: center;
            margin: .55rem 0 0;
        }

        .erp-pagination-item {
            align-items: center;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
            color: #374151;
            display: inline-flex;
            font-size: .82rem;
            font-weight: 700;
            height: 34px;
            justify-content: center;
            min-width: 34px;
            padding: 0 .55rem;
            text-decoration: none;
            transition: background 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
        }

        .erp-pagination-item:hover {
            background: #eff6ff;
            border-color: #0d6efd;
            color: #0d6efd;
            text-decoration: none;
        }

        .erp-pagination-item.active {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }

        .erp-pagination-item.disabled {
            background: #f9fafb;
            color: #9ca3af;
            cursor: not-allowed;
            opacity: .7;
        }

        .erp-pagination-item i {
            font-size: .9rem;
            line-height: 1;
        }
    </style>

    <nav role="navigation" aria-label="Paginacion" class="erp-pagination">
        @if ($paginator->onFirstPage())
            <span class="erp-pagination-item disabled" aria-disabled="true" aria-label="Anterior">
                <i class="bi bi-chevron-left"></i>
            </span>
        @else
            <a class="erp-pagination-item" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior">
                <i class="bi bi-chevron-left"></i>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="erp-pagination-item disabled" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="erp-pagination-item active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="erp-pagination-item" href="{{ $url }}" aria-label="Pagina {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="erp-pagination-item" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente">
                <i class="bi bi-chevron-right"></i>
            </a>
        @else
            <span class="erp-pagination-item disabled" aria-disabled="true" aria-label="Siguiente">
                <i class="bi bi-chevron-right"></i>
            </span>
        @endif
    </nav>
@endif
