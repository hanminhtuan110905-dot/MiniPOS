<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class StaffReportController extends Controller
{
    private const ZONE = 'Asia/Ho_Chi_Minh';

    private const METHODS = ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản', 'card' => 'Quẹt thẻ', 'wallet' => 'Ví điện tử'];

    public function __invoke(Request $request, Store $store)
    {
        $store->check('manage');
        $people = $store->shop->users()->orderBy('users.name')->pluck('users.name', 'users.id');
        $today = now(self::ZONE)->startOfDay();
        $filter = validator($request->only('from', 'to', 'by', 'channel', 'staff', 'export') + [
            'from' => $today->copy()->subDays(6)->toDateString(), 'to' => $today->toDateString(),
            'by' => 'seller', 'channel' => 'all', 'staff' => 'all',
        ], [
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'by' => 'required|in:seller,cashier', 'channel' => 'required|in:all,pos,online',
            'staff' => ['required', 'string', Rule::in(['all', 'unknown', ...$people->keys()])],
            'export' => 'sometimes|in:csv',
        ], ['to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.'])->validate();
        $from = Carbon::parse($filter['from'], self::ZONE);
        $to = Carbon::parse($filter['to'], self::ZONE);
        $cashier = $filter['by'] === 'cashier';
        $date = $cashier ? 'p.created_at' : 'orders.created_at';
        $actor = $cashier ? 'p.user_id' : 'orders.seller_id';
        $orders = $store->orders()->where('orders.branch_id', $store->branch->id)
            ->where($date, '>=', $from->copy()->utc())->where($date, '<', $to->copy()->addDay()->utc())
            ->when($filter['channel'] !== 'all', fn ($q) => $q->where('orders.channel', $filter['channel']))
            ->when($filter['staff'] !== 'all', fn ($q) => $q->where($actor, $filter['staff'] === 'unknown' ? null : $filter['staff']))
            ->select($actor.' as staff_id')->groupBy($actor);
        if ($cashier) {
            // Một hóa đơn có thể chia nhiều phương thức, hoặc được hoàn bởi thu ngân khác.
            $orders->join('payments as p', 'p.order_id', '=', 'orders.id')->where('p.shop_id', $store->id)
                ->selectRaw('COUNT(DISTINCT CASE WHEN p.amount > 0 THEN p.order_id END) AS sold,
                    SUM(CASE WHEN p.amount > 0 THEN p.amount ELSE 0 END) AS received,
                    COUNT(DISTINCT CASE WHEN p.amount < 0 THEN p.order_id END) AS returns_count,
                    SUM(CASE WHEN p.amount < 0 THEN -p.amount ELSE 0 END) AS refunds, SUM(p.amount) AS net');
            foreach (self::METHODS as $key => $name) {
                $orders->selectRaw("SUM(CASE WHEN p.method = ? THEN p.amount ELSE 0 END) AS {$key}", [$key]);
            }
            $columns = ['sold' => 'Đơn thu tiền', 'received' => 'Tổng thu', 'returns_count' => 'Đơn hoàn tiền', 'refunds' => 'Tiền hoàn'] + self::METHODS + ['net' => 'Thực thu'];
            $formulas = ['net' => '[4] − [6]'];
        } else {
            // Gom riêng hàng và tiền về một dòng mỗi đơn trước khi cộng theo người bán.
            $payments = DB::table('payments')->where('shop_id', $store->id)->select('order_id');
            foreach (self::METHODS as $key => $name) {
                $payments->selectRaw("SUM(CASE WHEN method = ? THEN amount ELSE 0 END) AS {$key}", [$key]);
            }
            $items = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
                ->where('o.shop_id', $store->id)->selectRaw('i.order_id, SUM(i.quantity) AS qty')->groupBy('i.order_id');
            $orders->whereIn('orders.status', ['completed', 'returned'])
                ->leftJoinSub($items, 'lines', 'lines.order_id', '=', 'orders.id')
                ->leftJoinSub($payments->selectRaw('SUM(amount) AS paid')->groupBy('order_id'), 'p', 'p.order_id', '=', 'orders.id')
                ->selectRaw('COUNT(*) AS sold, SUM(lines.qty) AS units, SUM(orders.total+orders.discount) AS gross,
                    SUM(orders.discount) AS discount, SUM(CASE WHEN orders.refunded > 0 THEN 1 ELSE 0 END) AS returns_count,
                    SUM(orders.refunded) AS refunds, SUM(orders.total)-SUM(orders.refunded) AS revenue,
                    SUM(orders.debt) AS debt, SUM(p.paid) AS net');
            foreach (self::METHODS as $key => $name) {
                $orders->selectRaw("SUM(p.{$key}) AS {$key}");
            }
            $columns = ['sold' => 'Hóa đơn bán', 'units' => 'Tổng SP', 'gross' => 'Tổng bán', 'discount' => 'Chiết khấu',
                'returns_count' => 'Đơn có hoàn', 'refunds' => 'Giá trị trả', 'revenue' => 'Doanh thu sau trả'] + self::METHODS + ['debt' => 'Còn nợ', 'net' => 'Thực thu'];
            $formulas = ['revenue' => '[5] − [6] − [8]', 'net' => '[10] + … + [13]'];
        }
        $rows = $orders->orderByDesc('net')->orderBy($actor)->toBase()->get()->map(function ($row) use ($people, $columns) {
            $entry = ['id' => $row->staff_id, 'name' => $row->staff_id === null ? 'Chưa phân công' : $people->get($row->staff_id, 'Nhân viên cũ')];
            foreach ($columns as $key => $label) {
                $entry[$key] = (int) $row->$key;
            }

            return $entry;
        });
        $total = ['name' => 'Tổng'];
        foreach ($columns as $key => $label) {
            $total[$key] = $rows->sum($key);
        }
        if (isset($filter['export'])) {
            return response()->streamDownload(function () use ($columns, $rows, $total) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Nhân viên', ...array_values($columns)], ',', '"', '');
                foreach ([...$rows, $total] as $row) {
                    $name = preg_match('/^[\s\p{C}]*[=+@-]/u', $row['name']) ? "'".$row['name'] : $row['name'];
                    fputcsv($out, [$name, ...array_values(array_intersect_key($row, $columns))], ',', '"', '');
                }
                fclose($out);
            }, "nhan-vien-{$filter['by']}-{$filter['from']}-{$filter['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('minipos.staff',compact('filter','today','from','to','cashier','people','columns','formulas','rows','total'));
    }
}
