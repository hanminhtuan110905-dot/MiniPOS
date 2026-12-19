<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Inventory;
use App\Retail\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogFileController extends Controller
{
    private const COLUMNS = ['sku', 'name', 'color', 'size', 'category', 'unit', 'price', 'cost', 'stock_on_hand'];

    public function download(Request $r, Store $s)
    {
        $s->check('manage');
        $sample = $r->boolean('sample');

        return response()->streamDownload(function () use ($s, $sample, $r) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, ',', '"', '');
            if ($sample) {
                fputcsv($out, ['PL-M', 'Áo polo', 'Trắng', 'M', 'Áo', 'cái', 350000, 170000, 5], ',', '"', '');
            } else {
                foreach (ProductController::filtered($s, $r)->select(self::COLUMNS)->orderBy('id')->cursor() as $item) {
                    $values = [];
                    foreach (self::COLUMNS as $field) {
                        $value = (string) $item->$field;
                        $values[] = preg_match('/^\s*[=+@-]/u', $value) ? "'".$value : $value;
                    }
                    fputcsv($out, $values, ',', '"', '');
                }
            }
            fclose($out);
        }, $sample ? 'mau-san-pham.csv' : 'san-pham.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function key(Store $s, string $token): string
    {
        return "catalog:{$s->id}:{$s->user->id}:$token";
    }

    public function preview(Request $r, Store $s)
    {
        $s->check('manage');
        $file = $r->validate(['catalog' => 'required|file|max:2048'])['catalog'];
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgets($handle);
        $header = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $header));
        $sep = str_contains($header, ';') ? ';' : ',';
        $columns = str_getcsv($header, $sep, '"', '');
        if (count($columns) !== count(self::COLUMNS) || array_diff(self::COLUMNS, $columns)) {
            throw ValidationException::withMessages(['catalog' => 'Tiêu đề cột chưa đúng. Dùng file mẫu CSV UTF-8.']);
        }
        $rows = $issues = $seen = [];
        $n = 1;
        while (($fields = fgetcsv($handle, null, $sep, '"', '')) !== false) {
            $n++;
            if ($n > 1001) {
                throw ValidationException::withMessages(['catalog' => 'Mỗi đợt tối đa 1.000 dòng. Hãy chia nhỏ file.']);
            }
            if ($fields === [null]) {
                continue;
            }
            if (count($fields) !== count($columns) || ! mb_check_encoding($fields, 'UTF-8')) {
                $issues[$n] = 'Sai số cột hoặc bảng mã.';

                continue;
            }
            $row = array_combine($columns, array_map('trim', $fields));
            $validator = Validator::make($row, [
                'sku' => 'required|string|max:80', 'name' => 'required|string|max:165', 'color' => 'max:40', 'size' => 'max:32',
                'category' => 'max:100', 'unit' => 'required|string|max:24', 'price' => 'required|integer|between:0,1000000000',
                'cost' => 'required|integer|between:0,1000000000', 'stock_on_hand' => 'required|integer|between:0,1000000',
            ]);
            $sku = mb_strtoupper($row['sku']);
            if ($validator->fails()) {
                $issues[$n] = 'Cột không hợp lệ: '.implode(', ', array_keys($validator->failed()));
            } elseif (isset($seen[$sku])) {
                $issues[$n] = 'Mã trùng với dòng '.$seen[$sku];
            } else {
                $seen[$sku] = $n;
                $rows[$n] = $row;
            }
        }
        fclose($handle);
        foreach (array_chunk(array_column($rows, 'sku'), 400) as $chunk) {
            foreach ($s->products()->whereIn('sku', $chunk)->pluck('sku') as $sku) {
                $line = $seen[mb_strtoupper($sku)] ?? null;
                if ($line !== null) {
                    unset($rows[$line]);
                    $issues[$line] = 'Mã đã tồn tại trong shop.';
                }
            }
        }
        $token = Str::uuid()->toString();
        if ($rows) {
            Cache::put($this->key($s, $token), $rows, now()->addMinutes(15));
        }

        return view('minipos.import', compact('rows', 'issues', 'token'));
    }

    public function commit(Request $r, Store $s)
    {
        $s->check('manage');
        $key = $this->key($s, $r->validate(['token' => 'required|uuid'])['token']);
        $rows = Cache::get($key);
        if (! $rows) {
            return redirect()->route('products.index')->withErrors(['catalog' => 'Phiên nhập đã hết hạn. Hãy chọn lại file.']);
        }
        try {
            DB::transaction(function () use ($rows, $s) {
                foreach ($rows as $row) {
                    $units = (int) $row['stock_on_hand'];
                    unset($row['stock_on_hand']);
                    $p = $s->products()->create($row + ['shop_id' => $s->id, 'warehouse_id' => $s->branch->warehouse_id]);
                    if ($units) {
                        Inventory::move($s, $p, 'initial', $units, 0, null, 'Nhập từ CSV');
                    }
                }
            });
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('products.index')->withErrors(['catalog' => 'Mã hàng bị trùng. Chưa nhập dòng nào, hãy kiểm tra lại file.']);
        }
        Cache::forget($key);

        return redirect()->route('products.index')->with('ok', 'Đã nhập '.count($rows).' mã hàng.');
    }
}
