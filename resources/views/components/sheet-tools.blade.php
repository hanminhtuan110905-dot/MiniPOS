@props(['columns'=>true,'print'=>true])
<div class="report-actions sheet-tools hide-print">
    {{ $slot }}
    @if($print)
        <button type="button" data-print><x-i name="Printer"/> In trang</button>
    @endif
    @if($columns)
        <details data-columns hidden>
            <summary class="btn" aria-label="Chọn cột hiển thị" title="Chọn cột hiển thị"><x-i name="Table2"/></summary>
            <div class="report-pop"></div>
        </details>
    @endif
</div>
