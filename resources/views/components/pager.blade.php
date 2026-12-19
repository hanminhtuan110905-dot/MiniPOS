<div class="pager row">
    <span>{{ $data->firstItem() ?? 0 }} – {{ $data->lastItem() ?? 0 }} / {{ number_format($data->total(),0,',','.') }} {{ $label }}</span>
    @if($data->hasPages())
        <div class="flex">
            @if(!$data->onFirstPage())<a class="btn" href="{{ $data->previousPageUrl() }}">Trước</a>@endif
            <b>{{ $data->currentPage() }} / {{ $data->lastPage() }}</b>
            @if($data->hasMorePages())<a class="btn" href="{{ $data->nextPageUrl() }}">Sau</a>@endif
        </div>
    @endif
</div>
