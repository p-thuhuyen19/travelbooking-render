<?php

namespace App\Imports;

use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Khung nhập danh sách từ Excel/CSV. Xem trước và nhập thật chạy chung một đường,
 * xem trước chỉ khác ở chỗ hoàn tác, nên kết quả báo trước luôn đúng với lúc lưu.
 */
abstract class Importer
{
    public const MAX_ROWS = 1000;
    protected const SERVICES = ['Bus' => 'Xe khách', 'Flight' => 'Máy bay', 'Train' => 'Tàu hỏa'];

    /** Tên hiển thị, ví dụ "chuyến". */
    abstract public function noun(): string;

    /** @return array<string, array{0: string, 1: bool, 2: string}> khóa => [tên cột, bắt buộc, ghi chú] */
    abstract protected function columns(): array;

    /** Khóa dùng để nhận ra dòng trùng trong file. */
    abstract protected function identity(array $row): string;

    abstract protected function exists(array $row): bool;

    /** Lưu một dòng; ném RowError khi không hợp lệ. */
    abstract protected function store(array $row): void;

    /** Vài dòng mẫu trong file tải về. */
    abstract protected function examples(): array;

    /** Trang danh mục để tra cứu: tên trang => các dòng, dòng đầu là tiêu đề. */
    protected function references(): array
    {
        return [];
    }

    /** Ô chọn từ danh sách: khóa cột => [tên trang danh mục, chữ cột] hoặc danh sách giá trị. */
    protected function choices(): array
    {
        return [];
    }

    public function template(): string
    {
        $columns = $this->columns();
        $references = $this->references();
        $lists = [];
        foreach ($this->choices() as $key => $choice) {
            $index = array_search($key, array_keys($columns), true);
            $lists[$index] = isset($choice[0], $references[$choice[0]])
                ? "'$choice[0]'!\$$choice[1]\$2:\$$choice[1]\$".max(2, count($references[$choice[0]]))
                : '"'.implode(',', $choice).'"';
        }
        $guide = [['Cột', 'Bắt buộc', 'Cách điền']];
        foreach ($columns as [$label, $required, $note]) $guide[] = [$label, $required ? 'Có' : 'Không', $note];
        $guide[] = ['Lưu ý', '', 'Các dòng đầu ở trang "Danh sach" là dòng mẫu, hãy thay bằng dữ liệu của bạn. Không đổi tên các cột. Tối đa '.self::MAX_ROWS.' dòng mỗi lần.'];

        return Spreadsheet::write(['Danh sach' => ['rows' => [array_column($columns, 0), ...array_map(fn ($r) => array_map(fn ($k) => $r[$k] ?? '', array_keys($columns)), $this->examples())], 'lists' => $lists],
            'Huong dan' => ['rows' => $guide]] + array_map(fn ($rows) => ['rows' => $rows], $references));
    }

    /** @return array{total:int, added:int, skipped:array, errors:array, preview:array, columns:array} */
    public function run(array $sheet, bool $commit): array
    {
        $rows = $this->rows($sheet);
        $added = [];
        $skipped = $errors = $seen = [];
        DB::beginTransaction();
        try {
            $this->begin();
            foreach ($rows as $number => $row) {
                $name = trim((string) reset($row));
                try {
                    foreach ($this->columns() as $key => [$label, $required]) if ($required && $row[$key] === '') throw new RowError("Thiếu cột \"$label\".");
                    $identity = mb_strtolower($this->identity($row));
                    if (isset($seen[$identity])) throw new RowError("Trùng với dòng $seen[$identity] trong file.");
                    $seen[$identity] = $number;
                    if ($this->exists($row)) {
                        $skipped[] = ['row' => $number, 'name' => $name, 'message' => 'Đã có trong hệ thống, giữ nguyên bản cũ.'];
                        continue;
                    }
                    // Mỗi dòng một savepoint: dòng lỗi không kéo theo dòng khác.
                    DB::transaction(fn () => $this->store($row));
                    $added[] = ['row' => $number, 'cells' => array_map(fn ($key) => $this->show($key, $row[$key]), array_keys($this->columns()))];
                } catch (RowError $error) {
                    $errors[] = ['row' => $number, 'name' => $name, 'message' => $error->getMessage()];
                } catch (ValidationException $error) {
                    $errors[] = ['row' => $number, 'name' => $name, 'message' => collect($error->errors())->flatten()->first()];
                } catch (QueryException $error) {
                    $code = $error->errorInfo[1] ?? 0;
                    if (!in_array($code, [1062, 1264, 1406, 1452, 1644], true)) throw $error;
                    $errors[] = ['row' => $number, 'name' => $name, 'message' => $this->databaseMessage($code, (string) ($error->errorInfo[2] ?? ''))];
                }
            }
            $commit ? DB::commit() : DB::rollBack();
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }

        return ['total' => count($rows), 'added' => count($added), 'skipped' => $skipped, 'errors' => $errors,
            'columns' => array_column($this->columns(), 0), 'preview' => array_slice($added, 0, 100)];
    }

    /** Chạy một lần trước khi xét từng dòng, ví dụ để khóa bảng. */
    protected function begin(): void
    {
    }

    protected function databaseMessage(int $code, string $message): string
    {
        return $code === 1062 ? 'Trùng với dữ liệu đã có.' : 'Dữ liệu không đúng quy định của hệ thống.';
    }

    /** Ghép cột theo tên nên thứ tự cột trong file không quan trọng. */
    private function rows(array $sheet): array
    {
        $header = null;
        $rows = [];
        foreach ($sheet as $number => $cells) {
            if (!array_filter($cells, fn ($v) => $v !== '')) continue;
            if ($header === null) {
                $labels = array_map(fn ($v) => self::plain((string) $v), $cells);
                $header = $missing = [];
                foreach ($this->columns() as $key => [$label, $required]) {
                    $index = array_search(self::plain($label), $labels, true);
                    if ($index !== false) $header[$key] = $index;
                    elseif ($required) $missing[] = $label;
                }
                if ($missing) throw new RowError('File thiếu cột: '.implode(', ', $missing).'. Hãy dùng file mẫu của trang này.');
                continue;
            }
            $rows[$number] = [];
            foreach ($this->columns() as $key => $_) $rows[$number][$key] = isset($header[$key]) ? ($cells[$header[$key]] ?? '') : '';
        }
        if (!$rows) throw new RowError('File chưa có dòng dữ liệu nào.');
        if (count($rows) > self::MAX_ROWS) throw new RowError('File có '.count($rows).' dòng. Mỗi lần nhập tối đa '.self::MAX_ROWS.' dòng, hãy chia nhỏ file.');

        return $rows;
    }

    private function show(string $key, mixed $value): string
    {
        if ($value === '') return '';
        try {
            if (str_contains($key, 'date')) return CarbonImmutable::parse($this->date($value))->format('d/m/Y');
            if (str_contains($key, 'time')) return $this->time($value);
        } catch (RowError) {
        }

        return (string) $value;
    }

    protected static function plain(string $value): string
    {
        return Str::of($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->value();
    }

    /** Nhận số Excel (46381) hoặc chữ dd/mm/yyyy, yyyy-mm-dd. */
    protected function date(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            if ($value < 30000 || $value > 80000) throw new RowError("Ngày \"$value\" không hợp lệ.");

            return CarbonImmutable::create(1899, 12, 30)->addDays((int) floor($value))->toDateString();
        }
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $value, $m)) [$day, $month, $year] = [$m[1], $m[2], $m[3]];
        elseif (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $value, $m)) [$year, $month, $day] = [$m[1], $m[2], $m[3]];
        else throw new RowError("Ngày \"$value\" không đúng dạng ngày/tháng/năm, ví dụ 25/12/2026.");
        if (!checkdate((int) $month, (int) $day, (int) $year)) throw new RowError("Ngày \"$value\" không có thật.");

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    protected function time(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            $minutes = (int) round(($value - floor($value)) * 1440);

            return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
        }
        if (!preg_match('/^(\d{1,2})[:hg](\d{2})(?::\d{2})?$/i', $value, $m) || $m[1] > 23 || $m[2] > 59) throw new RowError("Giờ \"$value\" không đúng dạng giờ:phút, ví dụ 07:30.");

        return sprintf('%02d:%02d', $m[1], $m[2]);
    }

    /** Số nguyên không âm; nhận cả "250.000 đ". */
    protected function integer(mixed $value, string $label, int $min = 0, int $max = 9_999_999_999): ?int
    {
        if ($value === '') return null;
        $number = is_string($value) ? preg_replace('/[\s.,]|đ$|vnd$/iu', '', $value) : $value;
        if (!is_numeric($number) || floor((float) $number) != (float) $number || $number < $min || $number > $max) throw new RowError("$label \"$value\" không hợp lệ.");

        return (int) $number;
    }

    protected function choice(mixed $value, array $options, string $label): string
    {
        foreach ($options as $key => $text) if (in_array(self::plain((string) $value), [self::plain((string) $key), self::plain($text)], true)) return (string) $key;
        throw new RowError("$label \"$value\" không đúng. Chọn một trong: ".implode(', ', $options).'.');
    }

    protected function phone(mixed $value): ?string
    {
        if ($value === '') return null;
        $phone = preg_replace('/[\s().-]/', '', (string) $value);
        $phone = preg_replace('/^\+?84(?=\d{9}$)/', '0', $phone);
        // Excel hay bỏ số 0 ở đầu.
        if (preg_match('/^[1-9]\d{8}$/', $phone)) $phone = '0'.$phone;
        if (!preg_match('/^(0\d{9}|1[89]00\d{4,6}|02\d{9})$/', $phone)) throw new RowError("Số điện thoại \"$value\" không hợp lệ.");

        return $phone;
    }

    protected function email(mixed $value): string
    {
        $email = mb_strtolower(trim((string) $value));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) throw new RowError("Email \"$value\" không hợp lệ.");

        return $email;
    }

    protected function text(mixed $value, string $label, int $max): string
    {
        if (mb_strlen((string) $value) > $max) throw new RowError("$label dài quá $max ký tự.");

        return (string) $value;
    }

    protected function code(mixed $value, string $label, int $max): string
    {
        if (!preg_match('/^[\pL\pN][\pL\pN._\/-]*$/u', (string) $value)) throw new RowError("$label \"$value\" chỉ gồm chữ, số và dấu . _ / -");

        return $this->text($value, $label, $max);
    }

    /** Tìm nhà cung cấp theo mã hoặc tên. */
    protected function supplier(mixed $value, string $service): object
    {
        $row = DB::table('NHACUNGCAP')->where('KyHieuNhaCungCap', $value)->first() ?? DB::table('NHACUNGCAP')->where('TenNhaCungCap', $value)->first();
        if (!$row) throw new RowError("Không có nhà cung cấp \"$value\".");
        if (!DB::table('DICHVUNHACUNGCAP')->where(['MaNhaCungCap' => $row->MaNhaCungCap, 'LoaiPhuongTien' => $service])->exists()) throw new RowError("$row->TenNhaCungCap chưa khai báo dịch vụ ".self::SERVICES[$service].'.');

        return $row;
    }
}
