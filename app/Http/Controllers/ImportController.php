<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminAccess;
use App\Imports\Importer;
use App\Imports\RowError;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Nhập danh sách từ Excel/CSV cho các trang quản lý. Loại dữ liệu nằm trong route. */
class ImportController extends Controller
{
    private function importer(Request $request): Importer
    {
        return app($request->route()->defaults['importer']);
    }

    public function template(Request $request)
    {
        $importer = $this->importer($request);

        return response($importer->template(), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="mau-nhap-'.Str::slug($importer->noun()).'.xlsx"', 'Cache-Control' => 'no-store']);
    }

    public function store(Request $request)
    {
        AdminAccess::checkChange('create');
        $request->validate(['file' => 'required|file|max:5120', 'commit' => 'required|boolean'], ['file.*' => 'Chọn file Excel (.xlsx) hoặc CSV, tối đa 5 MB.']);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        try {
            if ($extension === 'xls') throw new RowError('File .xls là định dạng cũ. Trong Excel, chọn Lưu thành .xlsx rồi thử lại.');
            if (!in_array($extension, ['xlsx', 'csv'], true)) throw new RowError('Chỉ nhận file Excel (.xlsx) hoặc CSV.');
            set_time_limit(120);

            return response()->json($this->importer($request)->run(Spreadsheet::read($file->getRealPath(), $extension), $request->boolean('commit')));
        } catch (\Illuminate\Database\QueryException $error) {
            throw $error;
        } catch (\RuntimeException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }
}
