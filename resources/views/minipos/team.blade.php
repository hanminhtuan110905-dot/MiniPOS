@extends('minipos.layout')
@section('title','Cài đặt')
@section('content')
<section class="sheet team">
<div class="report-head"><h1>Cài đặt cửa hàng</h1>
    <a class="btn" href="{{ route('shops.index') }}"><x-i name="Store"/> Quản lý cửa hàng</a>
</div>
<div class="split">
<section>
    <h2>Nhân viên và phân quyền <small>{{ $members->count() }} thành viên</small></h2>
    <div class="table">
        <table>
            <thead><tr><th>#</th><th>Nhân viên</th><th>Email</th><th>Vai trò</th></tr></thead>
            <tbody>
            @foreach($members as $member)
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $member->name }}</td><td>{{ $member->email }}</td>
                <td>
            @if($member->pivot->role==='owner')<span class="chip">Chủ cửa hàng</span>
            @else
                <form method="post" class="flex" action="{{ route('access',$member->id) }}">
                    <x-fields/>
                    <select name="role" aria-label="Vai trò">
                        @foreach(array_slice($store::ROLES,1) as $key=>$role)
                        <option value="{{ $key }}" @selected($member->pivot->role===$key)>{{ $role }}</option>
                        @endforeach
                        <option value="remove">Gỡ khỏi shop</option>
                    </select>
                    <button data-ask="Cập nhật quyền của nhân viên này?">Lưu</button>
                </form>
            @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <h2>Mời nhân viên</h2>
    <div class="pad stack">
        <p>Quản lý được sửa giá và xử lý trả hàng. Thu ngân được bán và thu tiền. Thủ kho được nhập và xuất hàng.</p>
        <form method="post" class="flex" action="{{ route('invite') }}">
            <x-fields/>
            <select name="role" aria-label="Vai trò mới"><option value="cashier">Thu ngân</option><option value="warehouse">Thủ kho</option><option value="manager">Quản lý</option></select>
            <button class="primary"><x-i name="Plus"/> Tạo mã mời</button>
        </form>
        @if(session('code'))<label>Mã mời dùng một lần · sao chép ngay<input readonly value="{{ session('code') }}" data-copy></label>@endif
        <small>Gửi riêng mã cho nhân viên. Khi đăng ký, chọn Nhân viên. Người có tài khoản vào Chọn cửa hàng để nhập mã.</small>
        @foreach($invites as $invite)
        <form class="row" method="post" action="{{ route('revoke',$invite->id) }}"><x-fields/>
            <span>#{{ $invite->id }} · {{ $store::ROLES[$invite->role] }}<small>Hết hạn {{ \Illuminate\Support\Carbon::parse($invite->expires_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m H:i') }}</small></span>
            <button>Thu hồi</button>
        </form>
        @endforeach
    </div>
</section>
<section>
    <h2>Thông tin in trên hóa đơn</h2>
    <form action="{{ route('settings') }}" method="post" class="pad stack"><x-fields/>
        <label>Tên cửa hàng<input name="name" value="{{ $store->shop->name }}" required></label>
        <label>Điểm bán<input name="branch" value="{{ $store->branch->name }}" required></label>
        <label>Địa chỉ<input name="address" value="{{ $store->branch->address }}"></label>
        <label>Điện thoại<input name="phone" value="{{ $store->branch->phone }}"></label>
        <button class="primary">Lưu thay đổi</button>
    </form>
</section>
</div>
</section>
@endsection
