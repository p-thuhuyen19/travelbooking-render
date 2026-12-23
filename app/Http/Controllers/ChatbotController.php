<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    // Kiến thức về website: Gemini dựa vào đây, và đây cũng là câu trả lời dự phòng khi Gemini lỗi.
    // Khóa là mẫu nhận diện câu hỏi, viết không dấu.
    private const FAQ = [
        // Giới thiệu website, chatbot
        '(web|website)\b.*(lam gi|de lam|dung de|la gi|co gi|co nhung gi|ve gi)|travelbooking la gi|ban la (ai|gi)\b|ban (co the )?(giup|lam) (duoc )?(gi|nhung gi)'
            => 'TravelBooking là website đặt vé xe khách, máy bay và tàu hỏa. Mình là chatbot hỗ trợ: tìm chuyến, xem giá vé và ưu đãi, hướng dẫn đặt vé, thanh toán, tài khoản và tra cứu đơn.',
        'chuc nang|tinh nang|gioi thieu'
            => "TravelBooking là website đặt vé xe khách, máy bay và tàu hỏa. Các chức năng:\n- Tìm chuyến theo nơi đi, nơi đến, ngày đi; vé một chiều hoặc khứ hồi.\n- Chọn ghế (giữ tối đa 15 phút), nhập thông tin hành khách, dùng mã ưu đãi.\n- Thanh toán thử trong trang chi tiết đơn.\n- Đăng ký, đăng nhập, lấy lại mật khẩu, tra cứu đơn.\n- Đánh giá chuyến đã đi và gửi yêu cầu tới Trung tâm hỗ trợ.",
        // Hủy, hoàn vé
        '\b(huy|hoan)( lai)? (ve|don|tien|chuyen|cho)\b|\btra (lai )?ve\b|\btra lai tien|\b(ve|don)\b.*\bhuy\b|\bhuy\b.*\b(ve|don)\b|\b(hoan|huy) (huy|duoc)\b|chinh sach (huy|hoan)|refund|cancel'
            => 'Website không có chính sách hoàn, hủy vé. Bạn hãy kiểm tra kỹ chuyến, ngày giờ và thông tin hành khách trước khi thanh toán.',
        // Đổi vé, đổi chuyến, đổi ghế
        '\bdoi (ve|chuyen|ngay|gio)\b'
            => 'Website chưa hỗ trợ đổi vé. Bạn hãy kiểm tra kỹ chuyến, ngày giờ và thông tin hành khách trước khi thanh toán.',
        'quen (mat khau|pass)|(lay lai|doi|reset|khoi phuc) (mat khau|pass)'
            => 'Bạn đăng xuất, mở trang /quen-mat-khau, chọn Email hoặc Số điện thoại để nhận mã OTP.',
        'dang (ky|nhap)|tao tai khoan|\blog ?in\b'
            => 'Bạn dùng email hoặc số điện thoại để đăng ký và đăng nhập. Đăng nhập rồi thì bạn hỏi "đơn của tôi" để xem đơn đã đặt.',
        '(thanh toan|tra tien).*(loi|that bai|khong (duoc|thanh cong))|(loi|khong) .*thanh toan'
            => "Thanh toán lỗi thường do:\n- Hết 15 phút giữ ghế: bạn đặt đơn mới.\n- Chưa chọn đủ ghế cho mọi hành khách, mọi chiều đi và về.\n- Chuyến đã khởi hành hoặc ngừng bán.\n- Đơn đang có một giao dịch khác hoặc đã thanh toán: xem lại trạng thái đơn, đừng bấm thanh toán nhiều lần.\nWebsite chỉ thanh toán thử nên không trừ tiền thật. Vẫn lỗi thì bạn gửi mã đơn và ảnh lỗi tới Trung tâm hỗ trợ.",
        '^(?!.*(loi|that bai|khong (duoc|thanh cong|thanh toan))).*(thanh toan|tra tien|chuyen khoan|momo|zalopay|\bvisa\b|vi dien tu)'
            => 'Website hiện chỉ có thanh toán thử trong trang chi tiết đơn, chưa thu tiền thật.',
        '(cach|huong dan|lam sao|lam the nao|muon).*(dat|mua) ?(ve|cho)|(dat|mua) ve (nhu )?(the nao|sao)|khu hoi'
            => 'Bạn chọn nơi đi, nơi đến, ngày đi, bấm tìm kiếm, chọn chuyến và ghế rồi nhập thông tin hành khách. Website hỗ trợ vé một chiều và khứ hồi.',
        'giu (ghe|cho)|(chon|doi) (ghe|cho)|(ghe|cho).*giu'
            => 'Bạn chọn ghế sau khi chọn chuyến. Ghế được giữ tối đa 15 phút; hết thời gian mà chưa thanh toán thì đơn hết hạn và bạn cần đặt lại.',
        'hanh ly|ky gui|xach tay'
            => 'Mức hành lý xách tay và ký gửi tùy từng chuyến. Bạn cho mình biết nơi đi và nơi đến để xem chuyến cụ thể.',
        'danh gia|review'
            => 'Bạn đánh giá được từ 1 đến 5 sao, mỗi chuyến một lần, khi đã đăng nhập bằng tài khoản đặt vé, đơn đã được xác nhận, có vé và chuyến đã hoàn thành. Mình chưa có thông tin nút đánh giá nằm ở trang nào; nếu không thấy, bạn gửi yêu cầu ở Trung tâm hỗ trợ.',
        'ho tro|lien he|hotline|tong dai|khieu nai|nhan vien'
            => 'Bạn hãy gửi yêu cầu ở Trung tâm hỗ trợ trên website.',
        'phuong tien|loai ve|ban (ve )?(nhung )?gi\b|dich vu'
            => 'TravelBooking có vé xe khách, máy bay và tàu hỏa.',
    ];

    // Cách gọi khác của địa phương, viết không dấu.
    private const ALIASES = [
        'Thành phố Hồ Chí Minh' => 'ho chi minh|sai gon|saigon|tp ?\.? ?hcm|hcm|sg',
        'Hà Nội' => 'hn',
        'Đà Nẵng' => 'danang|dn',
    ];

    private const VEHICLES = ['Bus' => 'Xe khách', 'Flight' => 'Máy bay', 'Train' => 'Tàu hỏa'];

    // Thông tin công khai lấy từ CSDL khi Gemini không chạy: mẫu câu hỏi => mục dữ liệu.
    private const TOPICS = [
        'ben xe|san bay|nha ga|\bga\b|diem (don|tra)|dia chi' => 'points',
        'nha xe|nha cung cap|hang (xe|bay|tau|nao)|doi tac|so dien thoai|hotline|lien he|may sao|diem danh gia' => 'providers',
        'tuyen|bao xa|mat bao lau|(di|chay|bay) bao lau|may (tieng|gio)|khoang cach|bao nhieu km|di (duoc )?(nhung )?(dau|noi nao|tinh nao)|diem den' => 'routes',
        'loai (ghe|xe|may bay|tau)|hang ghe|ghe (gi|loai)\b' => 'seatTypes',
    ];

    private const STATUS = ['PendingConfirmation' => 'chờ xác nhận', 'Confirmed' => 'đã xác nhận',
        'Completed' => 'đã hoàn thành', 'Cancelled' => 'đã hủy', 'Expired' => 'đã hết hạn'];

    public function reply(Request $request)
    {
        $message = trim($request->validate(['message' => 'required|string|max:300'])['message']);
        $plain = Str::lower(Str::ascii($message));
        // Dữ liệu mật không bao giờ được đọc ra: từ chối ngay.
        if (preg_match('/doanh thu|loi nhuan|api ?key|co so du lieu|database|(danh sach|thong tin) (cua )?(khach|hanh khach|nguoi dung|tai khoan khac)|(mat khau|tai khoan|don|ve|email|so dien thoai) (cua )?(admin|quan tri|nguoi khac|khach khac)/', $plain)) {
            return response()->json(['reply' => 'Mình không cung cấp thông tin tài khoản, khách hàng, thanh toán, đơn vé của người khác hay dữ liệu nội bộ.']);
        }
        // Đơn đặt vé được trả lời ngay tại server, không gửi dữ liệu cá nhân cho AI.
        if (preg_match('/(don|ve) (dat ve |hang |da dat )?(cua )?(toi|minh)\b|(tra cuu|kiem tra|xem) (don|ve da)|ma don/', $plain)
            && !preg_match('/\b(huy|hoan|doi)\b/', $plain)) {
            try {
                return response()->json(['reply' => $this->orders()]);
            } catch (\Throwable $e) {
                report($e);
                // Chỉ hiện chi tiết lỗi khi APP_DEBUG=true.
                return response()->json(['reply' => 'Mình chưa tra cứu được đơn lúc này. Bạn hãy thử lại sau.']);
            }
        }

        // Gemini bắt buộc có key; dịch vụ kiểu OpenAI chạy trên máy (Ollama) thì không cần.
        $gemini = config('chatbot.provider') === 'gemini';
        if ($gemini && !config('chatbot.key')) return $this->fallback($plain, 'chưa nạp được GEMINI_API_KEY');

        $history = $request->session()->get('chatbot', []);
        $contents = [...$history, ['role' => 'user', 'parts' => [['text' => $message]]]];
        try {
            $system = "Bạn là TravelBooking AI Chatbot của website đặt vé xe khách, máy bay, tàu hỏa. "
                ."Trả lời ngắn gọn, thân thiện, bằng ngôn ngữ của khách (mặc định tiếng Việt), không dùng markdown. "
                ."Hiểu cả câu không dấu, viết tắt, sai chính tả và câu hỏi nối tiếp. Câu hỏi có nhiều ý thì trả lời đủ từng ý. "
                ."Được trò chuyện, giải thích khái niệm và tư vấn du lịch chung bằng hiểu biết của bạn. "
                ."Riêng chuyến, giờ, giá, hành lý, ưu đãi, chính sách và chức năng của website thì chỉ dùng thông tin dưới đây, không bịa; "
                ."không có thì nói chưa có thông tin và hướng khách tới Trung tâm hỗ trợ. "
                ."Website KHÔNG có chính sách hoàn, hủy vé: không hướng dẫn cách hủy, không hứa hoàn tiền. "
                ."Số ghế trống trong danh sách chuyến là tại thời điểm hỏi và có thể thay đổi. Bạn không tự đặt, đổi vé hay thanh toán. "
                ."Không cung cấp thông tin tài khoản, khách hàng, thanh toán, đơn vé của người khác, doanh thu hay dữ liệu nội bộ. "
                ."Khách muốn tìm chuyến mà chưa rõ nơi đi, nơi đến thì hỏi lại, đồng thời gợi ý chuyến đang có.\n"
                ."THÔNG TIN WEBSITE:\n".implode("\n", self::FAQ)."\n".$this->context($plain);
            $reply = $gemini ? $this->askGemini($system, $contents) : $this->askOpenAi($system, $contents);
        } catch (\Throwable $e) {
            report($e);
            $reason = $e instanceof \Illuminate\Http\Client\RequestException
                ? 'HTTP '.$e->response->status().' - '.$e->response->json('error.message')
                : $e->getMessage();
            return $this->fallback($plain, $reason);
        }
        if ($reply === '') return $this->fallback($plain, 'AI trả về câu trả lời rỗng');

        // Giữ 3 lượt gần nhất để hiểu câu hỏi nối tiếp.
        $request->session()->put('chatbot', array_slice([...$contents, ['role' => 'model', 'parts' => [['text' => $reply]]]], -6));

        return response()->json(['reply' => $reply]);
    }

    private function askGemini(string $system, array $contents): string
    {
        $response = Http::withHeaders(['x-goog-api-key' => config('chatbot.key')])->timeout((int) config('chatbot.timeout'))
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('chatbot.model').':generateContent', [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => $contents,
                'generationConfig' => ['maxOutputTokens' => 2048],
            ])->throw();

        return (string) collect($response->json('candidates.0.content.parts'))
            ->reject(fn ($part) => $part['thought'] ?? false)->pluck('text')->implode('');
    }

    // Dùng cho Groq, OpenRouter, Ollama... (cùng định dạng API của OpenAI).
    private function askOpenAi(string $system, array $contents): string
    {
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($contents as $turn) {
            $messages[] = ['role' => $turn['role'] === 'model' ? 'assistant' : 'user', 'content' => $turn['parts'][0]['text']];
        }
        $headers = config('chatbot.key') ? ['Authorization' => 'Bearer '.config('chatbot.key')] : [];
        $response = Http::withHeaders($headers)->timeout((int) config('chatbot.timeout'))
            ->post(config('chatbot.url'), [
                'model' => config('chatbot.model'),
                'messages' => $messages,
                'max_tokens' => 2048,
            ])->throw();

        return trim((string) $response->json('choices.0.message.content'));
    }

    private function time(string $value): string
    {
        return CarbonImmutable::parse($value, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
    }

    private function orders(): string
    {
        // Cookie "ghi nhớ đăng nhập" cũ khiến Laravel tìm bảng users (không có trong CSDL TravelBooking):
        // khi đó coi như chưa đăng nhập.
        try {
            $loggedIn = Auth::check();
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            $loggedIn = false;
        }
        if (!$loggedIn) return 'Bạn có thể vào Tra cứu đơn và nhập mã đơn cùng email hoặc số điện thoại, hoặc đăng nhập để xem đơn của mình.';

        $orders = DB::table('DONDATVE as d')->join('HANHTRINH as h', 'h.MaDon', '=', 'd.MaDon')
            ->join('CHUYEN as c', 'c.MaChuyen', '=', 'h.MaChuyen')->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->where('d.MaTaiKhoan', Auth::id())->orderByDesc('d.MaDon')->orderBy('c.ThoiGianKhoiHanh')->limit(10)
            ->get(['d.MaTraCuu', 'd.TrangThai', 'd.TongTien', 't.TenTuyen', 'c.ThoiGianKhoiHanh']);
        if ($orders->isEmpty()) return 'Tài khoản của bạn chưa có đơn đặt vé nào.';

        return "Đơn gần đây của bạn:\n".$orders->map(fn ($o) => "{$o->MaTraCuu}: {$o->TenTuyen}, khởi hành "
            .$this->time($o->ThoiGianKhoiHanh).', '.(self::STATUS[$o->TrangThai] ?? $o->TrangThai)
            .', tổng đơn '.number_format($o->TongTien, 0, ',', '.').' đ')->implode("\n");
    }

    // Câu trả lời dự phòng; khi APP_DEBUG=true thì kèm lý do AI không chạy.
    private function fallback(string $plain, string $reason)
    {

        return response()->json(['reply' => $this->offline($plain)]);
    }

    // Trả lời không cần AI (thiếu key, hết lượt, mất mạng).
    private function offline(string $plain): string
    {
        $answers = [];
        foreach (self::FAQ as $pattern => $answer) {
            if (preg_match("/{$pattern}/", $plain)) $answers[] = $answer;
        }

        try {
            if (preg_match('/uu dai|khuyen mai|giam gia|ma giam|voucher|coupon/', $plain)) {
                $coupons = $this->coupons();
                $answers[] = $coupons ? "Ưu đãi đang có:\n{$coupons}" : 'Hiện chưa có ưu đãi nào.';
            }
            $found = false;
            foreach (self::TOPICS as $pattern => $section) {
                if (preg_match("/{$pattern}/", $plain) && ($text = $this->{$section}())) {
                    $answers[] = $text;
                    $found = true;
                }
            }
            // Hỏi cách làm, chính sách hoặc thông tin khác thì không kèm danh sách chuyến.
            if ($this->cities($plain) && !$answers
                || !$found && preg_match('/(co|tim|xem) .*(chuyen|xe)\b|chuyen (nao|sap)|gia ve|bao nhieu tien|lich (trinh|chay|bay)/', $plain)
                || preg_match('/con (ghe|cho|ve)\b|ghe trong|may ghe|het (ve|cho|ghe)/', $plain)) {
                $trips = $this->trips($plain, 5);
                $answers[] = $trips ? "Một số chuyến sắp tới:\n{$trips}" : 'Hiện chưa có chuyến phù hợp sắp khởi hành.';
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if ($answers) return implode("\n\n", $answers);
        if (preg_match('/\b(cam on|thanks|thank you)\b/', $plain)) return 'Không có gì. Chúc bạn có chuyến đi vui vẻ!';
        $help = 'Mình có thể giúp tìm chuyến, giá vé, ưu đãi, cách đặt vé, thanh toán, tài khoản và tra cứu đơn.';
        if (preg_match('/^(xin )?(chao|hello|hi|alo)\b/', $plain)) return "Chào bạn! {$help}";

        return "Mình chưa hiểu rõ câu hỏi. {$help} Việc khác bạn hãy gửi yêu cầu ở Trung tâm hỗ trợ.";
    }

    // Địa phương được nhắc trong câu hỏi.
    private function cities(string $plain): array
    {
        return collect(DB::select('select TenDiaPhuong from DIAPHUONG'))->pluck('TenDiaPhuong')->filter(function ($city) use ($plain) {
            $names = preg_quote(Str::lower(Str::ascii($city)), '/');
            if (isset(self::ALIASES[$city])) $names .= '|'.self::ALIASES[$city];
            return preg_match("/\\b({$names})\\b/", $plain);
        })->values()->all();
    }

    // Mọi truy vấn công khai bên dưới chỉ chọn đúng cột được phép hiển thị. Không đọc TAIKHOAN,
    // DATLAIMATKHAU, LIENKETDANGNHAP, HANHKHACH, THANHTOAN, VE; bảng đặt ghế chỉ dùng để đếm.
    private function trips(string $plain, int $limit): string
    {
        $now = \App\Support\TravelClock::nowUtc()->format('Y-m-d H:i:s');
        $where = "c.TrangThai = 'Scheduled' and c.ThoiGianKhoiHanh > ? and t.HoatDong = 1 and n.HoatDong = 1";
        $bindings = [$now, $now];
        $in = function (string $column, array $values) use (&$bindings): string {
            array_push($bindings, ...$values);
            return "{$column} in (".implode(',', array_fill(0, count($values), '?')).')';
        };

        // Nhắc tên địa phương thì chỉ lấy chuyến liên quan; nhắc từ hai nơi thì lấy chuyến nối giữa chúng.
        $cities = $this->cities($plain);
        if (count($cities) > 1) $where .= ' and '.$in('da.TenDiaPhuong', $cities).' and '.$in('db.TenDiaPhuong', $cities);
        elseif ($cities) $where .= ' and ('.$in('da.TenDiaPhuong', $cities).' or '.$in('db.TenDiaPhuong', $cities).')';

        $types = array_keys(array_filter([
            'Bus' => preg_match('/xe khach|xe do|xe giuong|\bbus\b/', $plain),
            'Flight' => preg_match('/may bay|chuyen bay|ve bay/', $plain),
            'Train' => preg_match('/tau hoa|tau lua|ve tau|\btrain\b/', $plain),
        ]));
        if ($types) $where .= ' and '.$in('t.LoaiPhuongTien', $types);

        $rows = DB::select("select t.LoaiPhuongTien, da.TenDiaPhuong as NoiDi, db.TenDiaPhuong as NoiDen,
                a.TenDiem as DiemDon, b.TenDiem as DiemTra, c.ThoiGianKhoiHanh, c.ThoiGianDen, c.GiaVe,
                c.HanhLyXachTay, c.HanhLyKyGui, n.TenNhaCungCap,
                (select count(*) from GHETHEOCHUYEN g where g.MaChuyen = c.MaChuyen and g.MoBan = 1
                    and not exists (select 1 from CHITIETDATVE ct where ct.MaChuyen = g.MaChuyen and ct.MaGhe = g.MaGhe
                        and (ct.TrangThai = 'Confirmed' or (ct.TrangThai = 'Held' and ct.HetHanGiuGhe > ?)))) as GheTrong
            from CHUYEN c
            join TUYEN t on t.MaTuyen = c.MaTuyen
            join NHACUNGCAP n on n.MaNhaCungCap = t.MaNhaCungCap
            join DIEMDONTRA a on a.MaDiem = t.MaDiemDon join DIAPHUONG da on da.MaDiaPhuong = a.MaDiaPhuong
            join DIEMDONTRA b on b.MaDiem = t.MaDiemTra join DIAPHUONG db on db.MaDiaPhuong = b.MaDiaPhuong
            where {$where} order by c.ThoiGianKhoiHanh limit {$limit}", $bindings);

        return collect($rows)->map(fn ($t) => implode(' | ', array_filter([
            self::VEHICLES[$t->LoaiPhuongTien] ?? $t->LoaiPhuongTien, $t->NoiDi.' đi '.$t->NoiDen,
            'đón tại '.$t->DiemDon, 'trả tại '.$t->DiemTra,
            'đi '.$this->time($t->ThoiGianKhoiHanh), 'đến '.$this->time($t->ThoiGianDen),
            'từ '.$this->money($t->GiaVe), 'còn '.$t->GheTrong.' ghế',
            $t->HanhLyXachTay === null ? null : 'xách tay '.(float) $t->HanhLyXachTay.' kg',
            $t->HanhLyKyGui === null ? null : 'ký gửi '.(float) $t->HanhLyKyGui.' kg',
            $t->TenNhaCungCap,
        ])))->implode("\n");
    }

    private function points(): string
    {
        return $this->section('Điểm đón trả', DB::select('select d.TenDiem, d.DiaChi, d.LoaiPhuongTien, p.TenDiaPhuong
            from DIEMDONTRA d join DIAPHUONG p on p.MaDiaPhuong = d.MaDiaPhuong order by p.TenDiaPhuong, d.LoaiPhuongTien limit 60'),
            fn ($d) => $d->TenDiem.' ('.self::VEHICLES[$d->LoaiPhuongTien].', '.$d->TenDiaPhuong.')'.($d->DiaChi ? ': '.$d->DiaChi : ''));
    }

    // Nhà cung cấp, số liên hệ công khai, chính sách đã đăng và điểm đánh giá trung bình (không kèm người đánh giá).
    private function providers(): string
    {
        return $this->section('Nhà cung cấp', DB::select("select n.TenNhaCungCap, n.SoDienThoai, v.LoaiPhuongTien, v.ChinhSach,
                (select avg(dg.SoSao) from DANHGIA dg join HANHTRINH h on h.MaHanhTrinh = dg.MaHanhTrinh
                    join CHUYEN c on c.MaChuyen = h.MaChuyen join TUYEN t on t.MaTuyen = c.MaTuyen
                    where dg.TrangThai = 'Published' and t.MaNhaCungCap = n.MaNhaCungCap and t.LoaiPhuongTien = v.LoaiPhuongTien) as Sao
            from NHACUNGCAP n join DICHVUNHACUNGCAP v on v.MaNhaCungCap = n.MaNhaCungCap
            where n.HoatDong = 1 order by n.TenNhaCungCap limit 60"),
            fn ($n) => $n->TenNhaCungCap.' ('.self::VEHICLES[$n->LoaiPhuongTien].')'
                .($n->SoDienThoai ? ', điện thoại '.$n->SoDienThoai : '')
                .($n->Sao ? ', đánh giá '.round($n->Sao, 1).'/5 sao' : '')
                .($n->ChinhSach ? ', chính sách: '.Str::limit($n->ChinhSach, 300) : ''));
    }

    private function routes(): string
    {
        return $this->section('Các tuyến', DB::select('select t.TenTuyen, t.LoaiPhuongTien, t.KhoangCachKm, t.ThoiGianDuKien, n.TenNhaCungCap
            from TUYEN t join NHACUNGCAP n on n.MaNhaCungCap = t.MaNhaCungCap
            where t.HoatDong = 1 and n.HoatDong = 1 order by t.TenTuyen limit 60'),
            fn ($t) => $t->TenTuyen.' ('.self::VEHICLES[$t->LoaiPhuongTien].', '.$t->TenNhaCungCap.')'
                .($t->KhoangCachKm ? ', '.$t->KhoangCachKm.' km' : '')
                .($t->ThoiGianDuKien ? ', khoảng '.intdiv($t->ThoiGianDuKien, 60).' giờ'.($t->ThoiGianDuKien % 60 ? ' '.($t->ThoiGianDuKien % 60).' phút' : '') : ''));
    }

    private function seatTypes(): string
    {
        return $this->section('Phương tiện và loại ghế', DB::select('select n.TenNhaCungCap, p.KieuPhuongTien, g.LoaiGhe, count(*) as SoGhe
            from PHUONGTIEN p join NHACUNGCAP n on n.MaNhaCungCap = p.MaNhaCungCap join GHE g on g.MaPhuongTien = p.MaPhuongTien
            where p.HoatDong = 1 and n.HoatDong = 1
            group by p.MaPhuongTien, n.TenNhaCungCap, p.KieuPhuongTien, g.LoaiGhe limit 60'),
            fn ($g) => $g->TenNhaCungCap.': '.$g->KieuPhuongTien.', '.$g->SoGhe.' ghế '.$g->LoaiGhe);
    }

    private function coupons(): string
    {
        $now = \App\Support\TravelClock::nowUtc()->format('Y-m-d H:i:s');

        return collect(DB::select('select MaApDung, TenUuDai, LoaiPhuongTien, LoaiGiamGia, GiaTriGiam, GiamToiDa, GiaTriDonToiThieu, NgayKetThuc
            from UUDAI where HoatDong = 1 and NgayBatDau <= ? and NgayKetThuc > ? limit 30', [$now, $now]))
            ->map(fn ($o) => $o->MaApDung.': '.$o->TenUuDai.', giảm '
                .($o->LoaiGiamGia === 'Percentage' ? (float) $o->GiaTriGiam.'%' : $this->money($o->GiaTriGiam))
                .($o->LoaiPhuongTien ? ', cho '.Str::lower(self::VEHICLES[$o->LoaiPhuongTien]) : '')
                .($o->GiamToiDa ? ', tối đa '.$this->money($o->GiamToiDa) : '')
                .($o->GiaTriDonToiThieu ? ', đơn từ '.$this->money($o->GiaTriDonToiThieu) : '')
                .', hết hạn '.$this->time($o->NgayKetThuc))->implode("\n");
    }

    private function money($value): string
    {
        return number_format((float) $value, 0, ',', '.').' đ';
    }

    private function section(string $title, array $rows, \Closure $line): string
    {
        return $rows ? "{$title}:\n".collect($rows)->map($line)->implode("\n") : '';
    }

    private function context(string $plain): string
    {
        return implode("\n", ['Hôm nay: '.\App\Support\TravelClock::nowUtc()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            "CHUYẾN:\n".$this->trips($plain, 60), "ƯU ĐÃI:\n".$this->coupons(),
            $this->points(), $this->providers(), $this->routes(), $this->seatTypes()]);
    }
}
