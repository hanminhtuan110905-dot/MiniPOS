@extends('minipos.layout')
@section('title', 'Báo cáo nhân viên')
@push('head')
    <script defer src="{{ asset('retail/staff.js') }}?v=1"></script>
@endpush
@section('content')
@php
    $fmt = static fn ($value) => number_format($value, 0, ',', '.');
    $channels = ['all'=>'Tất cả kênh', 'pos'=>'Tại quầy', 'online'=>'Giao hàng'];
    $modes = ['seller'=>'Người lập đơn', 'cashier'=>'Thu ngân'];
    $staff = ['all'=>'Tất cả nhân viên', 'unknown'=>'Chưa phân công'] + $people->all();
    $link = static fn ($params) => route('reports.staff', $params + $filter);
@endphp
<section class="staff-report">
    <div class="report-head">
        <h1>{{ $cashier ? 'Thực thu theo thu ngân' : 'Doanh thu theo nhân viên' }}</h1>
        <form class="report-query hide-print" action="{{ route('reports.staff') }}">
            <div class="date-pair">
                <span>Ngày</span>
                <input type="date" name="from" value="{{ $filter['from'] }}" required aria-label="Từ ngày">
                – <input type="date" name="to" value="{{ $filter['to'] }}" required aria-label="Đến ngày">
            </div>
            @foreach(['channel'=>['Kênh bán',$channels], 'by'=>['Loại nhân viên',$modes], 'staff'=>['Nhân viên',$staff]] as $key=>[$title,$options])
                <label><span>{{ $title }}</span>
                    <select name="{{ $key }}">
                        @foreach($options as $value=>$name)
                            <option value="{{ $value }}" @selected((string)$value===$filter[$key])>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <div class="report-run">
                <button class="primary" type="submit">Lọc</button>
                <details>
                    <summary class="btn primary" aria-label="Chọn nhanh thời gian"><x-i name="ChevronDown"/></summary>
                    <div class="report-pop">
                        @foreach([1,7,30] as $days)
                            <a href="{{ $link(['from'=>$today->copy()->subDays($days-1)->toDateString(),'to'=>$today->toDateString()]) }}">{{ $days === 1 ? 'Hôm nay' : $days.' ngày qua' }}</a>
                        @endforeach
                        <a href="{{ route('reports.staff') }}">Xóa bộ lọc</a>
                    </div>
                </details>
            </div>
        </form>
    </div>
    <div class="print-only">
        {{ $store->shop->name }} · {{ $store->branch->warehouse }} · {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }} · {{ $channels[$filter['channel']] }} · {{ $staff[$filter['staff']] }}
    </div>
    <div class="report-actions hide-print">
        <a class="btn" href="{{ $link(['export'=>'csv']) }}"><x-i name="Download"/> Xuất dữ liệu</a>
        <button data-print><x-i name="Printer"/> In báo cáo</button>
        <button id="count-cash"><x-i name="Banknote"/> Kiểm kê tiền</button>
        <details>
            <summary class="btn" aria-label="Chọn cột hiển thị" title="Chọn cột hiển thị"><x-i name="Table2"/></summary>
            <div class="report-pop">
                @foreach($columns as $key=>$title)
                    <label><input type="checkbox" data-column="{{ $key }}" checked> {{ $title }}</label>
                @endforeach
            </div>
        </details>
    </div>
    <div class="report-scroll" tabindex="0" role="region" aria-label="Bảng nhân viên">
        <table>
            <thead>
                <tr>
                    <th scope="col">#</th><th scope="col">Nhân viên</th>
                    @foreach($columns as $key=>$title)
                        <th scope="col" data-col="{{ $key }}" aria-sort="{{ $key==='net'?'descending':'none' }}">
                            <button data-sort="{{ $key }}"><x-i name="ChevronsUpDown"/>{{ $title }}</button>
                        </th>
                    @endforeach
                </tr>
                <tr class="report-refs">
                    <td>[1]</td><td>[2]</td>
                    @foreach($columns as $key=>$title)
                        <td data-col="{{ $key }}">{{ $formulas[$key] ?? '['.($loop->iteration+2).']' }}</td>
                    @endforeach
                </tr>
                <tr class="report-total">
                    <td></td><th scope="row">Tổng</th>
                    @foreach($columns as $key=>$title)
                        <td data-col="{{ $key }}" @class(['danger'=>$total[$key]<0])>{{ $fmt($total[$key]) }}</td>
                    @endforeach
                </tr>
            </thead>
            <tbody id="employees">
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <th scope="row">
                            @if($row['id']===null || $people->has($row['id']))
                                <a href="{{ $link(['staff'=>$row['id'] ?? 'unknown']) }}">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                        </th>
                        @foreach($columns as $key=>$title)
                            <td data-col="{{ $key }}" data-value="{{ $row[$key] }}" @class(['danger'=>$row[$key]<0])>{{ $row[$key] || $key==='net' ? $fmt($row[$key]) : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($rows->isEmpty())
        <p class="report-none">Chưa có giao dịch khớp bộ lọc. <a href="{{ route('reports.staff') }}">Xem 7 ngày qua</a></p>
    @endif
    <div class="report-foot">
        <span>{{ $store->branch->warehouse }} · {{ $rows->count() }} nhân viên · Đơn vị tính VND</span>
        <span>{{ $cashier ? 'Theo ngày thu hoặc hoàn tiền. Khoản hoàn được trừ ở người thực hiện.' : 'Theo ngày lập đơn đã hoàn thành hoặc trả hàng. Thực thu gồm cả khoản thu và hoàn sau ngày lập.' }}</span>
    </div>
    <dialog id="cash-check">
        <form method="dialog">
            <div class="title"><h2>Kiểm kê tiền mặt</h2><button aria-label="Đóng" data-close><x-i name="X"/></button></div>
            <p>Tiền mặt theo bộ lọc <b>{{ $fmt($total['cash']) }} đ</b>. Chưa tính tiền đầu ca và các khoản ngoài bán hàng.</p>
            <label>Tiền mặt đếm được sau khi trừ tiền đầu ca
                <input type="number" min="0" step="1" inputmode="numeric" placeholder="Nhập số tiền" autofocus>
            </label>
            <output data-cash="{{ $total['cash'] }}">Chênh lệch —</output>
            <small>Chỉ đối chiếu tại đây. Số đếm không được ghi vào sổ.</small>
        </form>
    </dialog>
</section>
@endsection
