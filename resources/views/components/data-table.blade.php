@props([
    'route' => null,
    'title' => null,
    'subtitle' => null,
    'searchPlaceholder' => 'Cari data...',
    'perPage' => null,
    'perPageText' => 'data',
    'total' => null,
    'totalLabel' => 'Data',
    'totalPrefix' => 'Total:',
])

<div {{ $attributes->merge(['class' => 'table-card']) }}>
    <div class="table-toolbar">
        @if (isset($toolbar))
            {{ $toolbar }}
        @elseif ($title)
            <div class="page-actions">
                <span class="table-cell-bold">{{ $title }}</span>
                @if (isset($subtitle) && (is_string($subtitle) ? trim($subtitle) !== '' : true))
                    <span class="table-cell-muted">&bull; {!! $subtitle !!}</span>
                @elseif ($total !== null)
                    <span class="table-cell-muted">&bull; {{ number_format($total) }} {{ $totalLabel }}</span>
                @endif
            </div>

            @if (isset($actions))
                <div class="page-actions">
                    {{ $actions }}
                </div>
            @endif
        @else
            <x-search-toolbar
                :action="$route"
                :search-placeholder="$searchPlaceholder"
                :per-page="$perPage"
                :per-page-text="$perPageText"
                :total="$total"
                :total-label="$totalLabel"
                :total-prefix="$totalPrefix"
            >
                <x-slot:filters>
                    {{ $filters ?? '' }}
                </x-slot:filters>
            </x-search-toolbar>
        @endif
    </div>

    <div class="table-responsive table-responsive-scroll">
        <table class="data-table">
            {{ $slot }}
        </table>
    </div>

    {{ $footer ?? '' }}
</div>

@if (auth()->check() && ! (auth()->user()->canAccessRoute('create') || auth()->user()->canAccessRoute('edit') || auth()->user()->canAccessRoute('delete')))
    <script data-table-hide-actions>
        (() => {
            const table = document.currentScript.previousElementSibling.querySelector(':scope > .table-responsive > .data-table');
            const actionIndex = [...table.querySelectorAll(':scope > thead > tr:first-child > th')]
                .findIndex(header => header.textContent.trim() === 'Aksi');

            if (actionIndex === -1) {
                return;
            }

            for (const row of table.rows) {
                let columnIndex = 0;

                for (const cell of row.cells) {
                    if (columnIndex <= actionIndex && actionIndex < columnIndex + cell.colSpan) {
                        if (cell.colSpan > 1) {
                            cell.colSpan -= 1;
                        } else {
                            cell.hidden = true;
                        }
                        break;
                    }
                    columnIndex += cell.colSpan;
                }
            }
        })();
    </script>
@endif
