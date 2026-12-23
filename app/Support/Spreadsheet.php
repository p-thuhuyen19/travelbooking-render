<?php

namespace App\Support;

use ZipArchive;

/** Đọc và tạo file bảng tính bằng ZipArchive có sẵn, không cần cài thêm gói. */
class Spreadsheet
{
    private const MAX_XML = 30_000_000;

    /** @return array<int, array<int, string|int|float>> dòng (số thứ tự như trong Excel) => ô */
    public static function read(string $path, string $extension): array
    {
        return strtolower($extension) === 'csv' ? self::readCsv($path) : self::readXlsx($path);
    }

    private static function readCsv(string $path): array
    {
        $text = file_get_contents($path);
        if (str_starts_with($text, "\xFF\xFE")) $text = mb_convert_encoding(substr($text, 2), 'UTF-8', 'UTF-16LE');
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!mb_check_encoding($text, 'UTF-8')) throw new \RuntimeException('File CSV không phải UTF-8 nên chữ tiếng Việt sẽ sai. Trong Excel, chọn Lưu thành "CSV UTF-8", hoặc dùng file .xlsx.');
        $first = strtok($text, "\n") ?: '';
        // Excel tiếng Việt lưu CSV bằng dấu chấm phẩy.
        $separator = collect([',', ';', "\t"])->sortByDesc(fn ($s) => substr_count($first, $s))->first();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        $rows = [];
        for ($n = 1; ($row = fgetcsv($stream, null, $separator, '"', '')) !== false; $n++) $rows[$n] = array_map(fn ($v) => trim((string) $v), $row);
        fclose($stream);

        return $rows;
    }

    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) throw new \RuntimeException('Không mở được file. Hãy lưu lại dưới dạng Excel (.xlsx) rồi thử lại.');
        try {
            $xml = function (string $name) use ($zip) {
                $stat = $zip->statName($name);
                if (!$stat) return null;
                if ($stat['size'] > self::MAX_XML) throw new \RuntimeException('File quá lớn. Hãy chia nhỏ rồi nhập từng phần.');
                $document = @simplexml_load_string($zip->getFromName($name), options: LIBXML_NONET | LIBXML_COMPACT);
                if (!$document) throw new \RuntimeException('File Excel bị hỏng, không đọc được.');

                return $document;
            };
            $text = fn ($node) => isset($node->t) ? (string) $node->t : collect($node->xpath('.//*[local-name()="r"]/*[local-name()="t"]'))->map(fn ($t) => (string) $t)->implode('');
            $strings = [];
            foreach ($xml('xl/sharedStrings.xml')?->si ?? [] as $item) $strings[] = $text($item);

            // Trang tính đầu tiên theo thứ tự hiển thị trong Excel.
            $id = (string) ($xml('xl/workbook.xml')?->sheets->sheet[0]?->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] ?? '');
            $target = 'worksheets/sheet1.xml';
            foreach ($xml('xl/_rels/workbook.xml.rels')?->Relationship ?? [] as $link) if ((string) $link['Id'] === $id) $target = (string) $link['Target'];
            $sheet = $xml(str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target);
            if (!$sheet) throw new \RuntimeException('Không tìm thấy trang tính nào trong file.');

            $rows = [];
            $number = 0;
            foreach ($sheet->sheetData->row as $row) {
                $number = (int) ($row['r'] ?? $number + 1);
                $column = -1;
                foreach ($row->c as $cell) {
                    $column = isset($cell['r']) ? self::column((string) $cell['r']) : $column + 1;
                    $value = (string) $cell->v;
                    $rows[$number][$column] = match ((string) $cell['t']) {
                        's' => trim($strings[(int) $value] ?? ''),
                        'inlineStr' => trim($text($cell->is)),
                        'str', 'e', 'b' => trim($value),
                        default => $value === '' ? '' : $value + 0,
                    };
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function column(string $reference): int
    {
        $index = 0;
        foreach (str_split(preg_replace('/[^A-Z]/', '', $reference)) as $letter) $index = $index * 26 + ord($letter) - 64;

        return $index - 1;
    }

    private static function letter(int $index): string
    {
        return ($index >= 26 ? chr(64 + intdiv($index, 26)) : '').chr(65 + $index % 26);
    }

    /**
     * Tạo file .xlsx. Mọi ô để dạng chữ, nhờ vậy Excel không tự đổi 05/12 thành 12/05 hay bỏ số 0 ở đầu số điện thoại.
     *
     * @param array<string, array{rows: array, lists?: array<int, string>}> $sheets lists: cột => công thức danh sách chọn
     */
    public static function write(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $e = fn ($v) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v), ENT_XML1 | ENT_QUOTES);
        $names = $links = $types = '';
        $n = 0;
        foreach ($sheets as $name => $sheet) {
            $n++;
            $names .= '<sheet name="'.$e($name)."\" sheetId=\"$n\" r:id=\"rId$n\"/>";
            $links .= "<Relationship Id=\"rId$n\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
            $types .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $width = max(array_map('count', $sheet['rows']));
            $cols = $body = $lists = '';
            for ($c = 0; $c < $width; $c++) {
                $length = max(array_map(fn ($r) => mb_strlen((string) ($r[$c] ?? '')), array_slice($sheet['rows'], 0, 200)));
                $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.min(60, max(12, $length + 3)).'" style="1" customWidth="1"/>';
            }
            foreach ($sheet['rows'] as $r => $row) {
                $body .= '<row r="'.($r + 1).'">';
                foreach (array_values($row) as $c => $value) $body .= '<c r="'.self::letter($c).($r + 1).'" s="'.($r ? 1 : 2).'" t="inlineStr"><is><t xml:space="preserve">'.$e($value).'</t></is></c>';
                $body .= '</row>';
            }
            foreach ($sheet['lists'] ?? [] as $c => $formula) {
                $l = self::letter($c);
                $lists .= "<dataValidation type=\"list\" allowBlank=\"1\" sqref=\"{$l}2:{$l}1001\"><formula1>".$e($formula).'</formula1></dataValidation>';
            }
            $zip->addFromString("xl/worksheets/sheet$n.xml", '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"'.($n === 1 ? ' tabSelected="1"' : '').'><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'.$cols.'</cols><sheetData>'.$body.'</sheetData>'
                .($lists ? '<dataValidations count="'.count($sheet['lists']).'">'.$lists.'</dataValidations>' : '').'</worksheet>');
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml', $head.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$types.'</Types>');
        $zip->addFromString('_rels/.rels', $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $head.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$names.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$links.'<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', $head.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF087580"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="3"><xf/><xf numFmtId="49" applyNumberFormat="1"/><xf numFmtId="49" fontId="1" fillId="2" applyNumberFormat="1" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
        $zip->close();
        $data = file_get_contents($path);
        unlink($path);

        return $data;
    }
}
