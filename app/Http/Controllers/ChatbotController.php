<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    private const CANCEL = 'Đơn chưa thanh toán có thể hủy trong trang chi tiết đơn. Đơn đã thanh toán chưa hỗ trợ hủy hay hoàn tiền.';

    // Số chuyến tối đa gửi cho AI. Gói miễn phí của Groq chỉ nhận khoảng 8.000 token mỗi phút.
    private const AI_TRIPS = 8;

    // Câu hỏi về chuyến, giá, giờ (không dấu).
    private const TRIP_ASK = '(co|tim|xem|liet ke) .*(chuyen|xe)\b|chuyen (nao|sap)|gia ve|gia bao nhieu|bao nhieu tien|lich (trinh|chay|bay)|(?<!mat )may gio|khoi hanh|con (ghe|cho|ve)\b|ghe trong|may ghe|het (ve|cho|ghe)';

    // Câu cần tư vấn hoặc viết bằng tiếng Anh: để AI trả lời.
    private const ADVICE = '\b(nen|goi y|tu van|choi|an gi|mon|du lich|thoi tiet|mua nay|so sanh|khac nhau|kinh nghiem|dac san|how|what|where|when|which|please|ticket|you)\b';

    // Câu hỏi nối tiếp lượt trước.
    private const FOLLOW_UP = '^(con|the|vay)\b|\bthi sao\b|\b(re|som|muon|tre|nhanh) (hon|nhat)\b|(chuyen|cai|xe|ve) (do|nay|kia|dau tien)\b|vua (roi|nay|hoi)';

    // Kiến thức về website: server tự trả lời câu quen thuộc bằng phần này, AI cũng dựa vào đây.
    // Khóa là mẫu nhận diện câu hỏi, viết không dấu.
    private const FAQ = [
        // Giới thiệu website, chatbot
        '(web|website)\b.*(lam gi|de lam|dung de|la gi|co gi|co nhung gi|ve gi)|travelbooking la gi|ban la (ai|gi)\b|ban (co the )?(giup|lam) (duoc )?(gi|nhung gi)'
            => 'TravelBooking là website đặt vé xe khách, máy bay và tàu hỏa. Mình là chatbot hỗ trợ: tìm chuyến, xem giá vé và ưu đãi, hướng dẫn đặt vé, thanh toán, tài khoản và tra cứu đơn.',
        'chuc nang|tinh nang|gioi thieu'
            => "TravelBooking là website đặt vé xe khách, máy bay và tàu hỏa. Các chức năng:\n- Tìm chuyến theo nơi đi, nơi đến, ngày đi; vé một chiều hoặc khứ hồi.\n- Chọn ghế, nhập thông tin hành khách, dùng mã ưu đãi.\n- Thanh toán bằng MoMo, VNPay hoặc thẻ (cổng thử nghiệm).\n- Đăng ký, đăng nhập, lấy lại mật khẩu, tra cứu đơn.\n- Đánh giá chuyến đã đi và gửi yêu cầu tới Trung tâm hỗ trợ.",
        // Hủy, hoàn vé
        '\b(huy|hoan)( lai)? (ve|don|tien|chuyen|cho)\b|\btra (lai )?ve\b|\btra lai tien|\b(ve|don)\b.*\bhuy\b|\bhuy\b.*\b(ve|don)\b|\b(hoan|huy) (huy|duoc)\b|chinh sach (huy|hoan)|refund|cancel'
            => self::CANCEL,
        // Đổi vé, đổi chuyến, đổi ghế
        '\bdoi (ve|chuyen|ngay|gio)\b'
            => 'Website chưa hỗ trợ đổi vé. Bạn hãy kiểm tra kỹ chuyến, ngày giờ và thông tin hành khách trước khi thanh toán.',
        'quen (mat khau|pass)|(lay lai|doi|reset|khoi phuc) (mat khau|pass)'
            => 'Bạn đăng xuất, mở trang /quen-mat-khau, chọn Email hoặc Số điện thoại để nhận mã OTP.',
        'dang (ky|nhap)|tao tai khoan|\blog ?in\b'
            => 'Bạn dùng email hoặc số điện thoại để đăng ký và đăng nhập. Đăng nhập rồi thì bạn hỏi "đơn của tôi" để xem đơn đã đặt.',
        '(thanh toan|tra tien).*(loi|that bai|khong (duoc|thanh cong))|(loi|khong) .*thanh toan'
            => "Thanh toán lỗi thường do:\n- Hết 10 phút giữ ghế: bạn đặt đơn mới.\n- Chưa chọn đủ ghế cho mọi hành khách, mọi chiều đi và về.\n- Chuyến đã khởi hành hoặc ngừng bán.\n- Đơn đang có một giao dịch khác hoặc đã thanh toán: xem lại trạng thái đơn, đừng bấm thanh toán nhiều lần.\nWebsite chỉ thanh toán thử nên không trừ tiền thật. Vẫn lỗi thì bạn gửi mã đơn và ảnh lỗi tới Trung tâm hỗ trợ.",
        '^(?!.*(loi|that bai|khong (duoc|thanh cong|thanh toan))).*(thanh toan|tra tien|chuyen khoan|momo|zalopay|\bvisa\b|vi dien tu)'
            => 'Bạn thanh toán được bằng MoMo, VNPay hoặc thẻ. Đây là cổng thử nghiệm nên không trừ tiền thật.',
        '(cach|huong dan|lam sao|lam the nao|muon).*(dat|mua) ?(ve|cho)|(dat|mua) ve (nhu )?(the nao|sao)|khu hoi'
            => 'Bạn chọn nơi đi, nơi đến, ngày đi, bấm tìm kiếm, chọn chuyến và ghế rồi nhập thông tin hành khách. Website hỗ trợ vé một chiều và khứ hồi.',
        'giu (ghe|cho)|(chon|doi) (ghe|cho)|(ghe|cho).*giu'
            => 'Ghế được giữ 10 phút từ lúc bạn chọn ghế đầu tiên, và tự giữ thêm khi bạn mở mã MoMo hoặc VNPay, tối đa 30 phút.',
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

    // Thông tin công khai lấy từ CSDL: mẫu câu hỏi => mục dữ liệu.
    private const TOPICS = [
        'ben xe|san bay|nha ga|\bga\b|diem (don|tra)|dia chi' => 'points',
        'nha xe|nha cung cap|hang (xe|bay|tau|nao)|doi tac|so dien thoai|hotline|lien he|may sao|diem danh gia' => 'providers',
        'tuyen|bao xa|mat bao lau|(di|chay|bay) bao lau|may tieng|mat may gio|khoang cach|bao nhieu km|di (duoc )?(nhung )?(dau|noi nao|tinh nao)|diem den' => 'routes',
        'loai (ghe|xe|may bay|tau)|hang ghe|ghe (gi|loai)\b' => 'seatTypes',
    ];

    private const HELP = 'Mình có thể giúp tìm chuyến, giá vé, ưu đãi, cách đặt vé, thanh toán, tài khoản và tra cứu đơn.';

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

        // Từ đây không dùng số điện thoại, email khách gõ vào: không gửi cho AI, không lưu vào lịch sử.
        $message = $this->mask($message);
        $plain = Str::lower(Str::ascii($message));
        $history = $request->session()->get('chatbot', []);
        $scope = $this->scope($plain, $history);

        // Câu quen thuộc: server trả lời ngay, không tốn token.
        if (($reply = $this->local($plain, $scope, (bool) $history)) !== null) {
            return $this->remember($request, $history, $message, $reply);
        }

        // Gemini bắt buộc có key; dịch vụ kiểu OpenAI chạy trên máy (Ollama) thì không cần.
        $gemini = config('chatbot.provider') === 'gemini';
        if ($gemini && !config('chatbot.key')) {
            Log::warning('Chatbot: chưa nạp được GEMINI_API_KEY, dùng câu trả lời mẫu.');
            return response()->json(['reply' => $this->offline($plain, $scope)]);
        }

        $contents = [...$history, ['role' => 'user', 'parts' => [['text' => $message]]]];
        try {
            $system = "Bạn là TravelBooking AI Chatbot của website đặt vé xe khách, máy bay, tàu hỏa. "
                ."Trả lời ngắn gọn (tối đa khoảng 120 từ), thân thiện, bằng ngôn ngữ của khách (mặc định tiếng Việt), không dùng markdown. "
                ."Hiểu cả câu không dấu, viết tắt, sai chính tả và câu hỏi nối tiếp. Câu hỏi có nhiều ý thì trả lời đủ từng ý. "
                ."Được trò chuyện, giải thích khái niệm và tư vấn du lịch chung; chỉ nêu điều bạn chắc chắn đúng. "
                ."Riêng chuyến, giờ, giá, hành lý, ưu đãi, chính sách và chức năng của website thì chỉ dùng thông tin dưới đây, không bịa; "
                ."không có thì nói chưa có thông tin và hướng khách tới Trung tâm hỗ trợ. "
                ."Chỉ nói là có chuyến khi chuyến đó nằm trong mục CHUYẾN; có tuyến không có nghĩa là đang có chuyến. "
                ."Về hủy vé chỉ nói đúng chính sách dưới đây, không hứa hoàn tiền. "
                ."Số ghế trống trong danh sách chuyến là tại thời điểm hỏi và có thể thay đổi. Bạn không tự đặt, đổi, hủy vé hay thanh toán. "
                ."Không cung cấp thông tin tài khoản, khách hàng, thanh toán, đơn vé của người khác, doanh thu hay dữ liệu nội bộ. "
                ."Khi nêu chuyến: tối đa 3 chuyến, mỗi chuyến cách nhau một dòng trống, chỉ gồm tuyến, hãng, ngày giờ, giá và số ghế còn; "
                ."không chép nguyên dòng dữ liệu có dấu | và bỏ chữ (mẫu). "
                ."Khách muốn tìm chuyến mà chưa rõ nơi đi, nơi đến thì hỏi lại.\n"
                ."THÔNG TIN WEBSITE:\n".$this->context($plain, $scope);
            $reply = $this->clean($gemini ? $this->askGemini($system, $contents) : $this->askOpenAi($system, $contents));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['reply' => $this->offline($plain, $scope)]);
        }
        if ($reply === '') {
            Log::warning('Chatbot: AI trả về câu trả lời rỗng, dùng câu trả lời mẫu.');
            return response()->json(['reply' => $this->offline($plain, $scope)]);
        }

        return $this->remember($request, $history, $message, $reply);
    }

    // Giữ 3 lượt gần nhất để hiểu câu hỏi nối tiếp; câu trả lời dài được cắt bớt cho đỡ tốn token.
    private function remember(Request $request, array $history, string $message, string $reply)
    {
        $request->session()->put('chatbot', array_slice([...$history,
            ['role' => 'user', 'parts' => [['text' => $message]]],
            ['role' => 'model', 'parts' => [['text' => Str::limit($reply, 500)]]]], -6));

        return response()->json(['reply' => $reply]);
    }

    private function mask(string $text): string
    {
        return preg_replace(['/[^\s@]+@[^\s@]+\.[^\s@]+/u', '/(?<!\d)\+?\d(?:[\s.\-]?\d){8,}/'], ['[email]', '[số đã ẩn]'], $text);
    }

    // Khung chat hiện chữ thuần nên bỏ ký hiệu markdown.
    private function clean(string $text): string
    {
        return trim(preg_replace(['/\*\*|__|`/', '/^#{1,6}\s+/m', '/^(\s*)\*\s+/m'], ['', '', '$1- '], $text));
    }

    // Câu hỏi không nhắc địa phương ("giá vé bao nhiêu?") thì hiểu theo địa phương ở lượt trước.
    private function scope(string $plain, array $history): string
    {
        try {
            if (!$this->cities($plain) && !preg_match('/^(co|xem) (nhung )?chuyen nao\W*$/', $plain)) {
                foreach (array_reverse($history) as $turn) {
                    $before = Str::lower(Str::ascii($turn['parts'][0]['text']));
                    if ($turn['role'] === 'user' && $this->cities($before)) return $plain.' ; '.$before;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $plain;
    }

    // Câu ngắn, chỉ có một ý mà server đã biết; còn lại trả về null để hỏi AI.
    private function local(string $plain, string $scope, bool $hasHistory): ?string
    {
        $words = count(preg_split('/\s+/', trim($plain)));
        if ($words <= 4 && ($hello = $this->smallTalk($plain))) return $hello;
        if ($words > 16 || preg_match('/'.self::ADVICE.'/', $plain)
            || $hasHistory && preg_match('/'.self::FOLLOW_UP.'/', $plain)) return null;
        // Nhắc địa phương trong câu dài mà không hỏi chuyến ("tàu hay máy bay đi Nha Trang thì tốt?") cũng để AI trả lời.
        if ($words > 6 && !$this->faq($plain) && !$this->asksCoupons($plain) && !$this->sections($plain)
            && !preg_match('/'.self::TRIP_ASK.'/', $plain)) return null;
        $answers = $this->answers($plain, $scope);

        return count($answers) === 1 ? $answers[0] : null;
    }

    private function smallTalk(string $plain): ?string
    {
        if (preg_match('/\b(cam on|thanks|thank you)\b/', $plain)) return 'Không có gì. Chúc bạn có chuyến đi vui vẻ!';

        return preg_match('/^(xin )?(chao|hello|hi|alo)\b/', $plain) ? 'Chào bạn! '.self::HELP : null;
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
                'max_tokens' => 900,
                // gpt-oss suy luận trước khi trả lời, phần đó cũng tính token.
                ...(str_contains((string) config('chatbot.model'), 'gpt-oss') ? ['reasoning_effort' => 'low'] : []),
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
            ->where('d.MaTaiKhoan', Auth::id())
            ->where(fn ($q) => $q->whereNull('d.LyDoHuy')->orWhere('d.LyDoHuy', '<>', \App\Services\BookingService::EDITED))->orderByDesc('d.MaDon')->orderBy('c.ThoiGianKhoiHanh')->limit(10)
            ->get(['d.MaTraCuu', 'd.TrangThai', 'd.TongTien', 't.TenTuyen', 'c.ThoiGianKhoiHanh']);
        if ($orders->isEmpty()) return 'Tài khoản của bạn chưa có đơn đặt vé nào.';

        return "Đơn gần đây của bạn:\n".$orders->map(fn ($o) => "{$o->MaTraCuu}: {$o->TenTuyen}, khởi hành "
            .$this->time($o->ThoiGianKhoiHanh).', '.(self::STATUS[$o->TrangThai] ?? $o->TrangThai)
            .', tổng đơn '.number_format($o->TongTien, 0, ',', '.').' đ')->implode("\n");
    }

    // Trả lời không cần AI (thiếu key, hết lượt, mất mạng).
    private function offline(string $plain, string $scope): string
    {
        if ($answers = $this->answers($plain, $scope)) return implode("\n\n", $answers);

        return $this->smallTalk($plain)
            ?? 'Mình chưa hiểu rõ câu hỏi. '.self::HELP.' Việc khác bạn hãy gửi yêu cầu ở Trung tâm hỗ trợ.';
    }

    // Mỗi phần tử là câu trả lời cho một ý mà server nhận ra trong câu hỏi.
    private function answers(string $plain, string $scope): array
    {
        $answers = $this->faq($plain);
        try {
            if ($this->asksCoupons($plain)) {
                $answers[] = $this->showCoupons();
            }
            $sections = array_map(fn ($text) => $this->shorten($text, $scope), $this->sections($plain));
            array_push($answers, ...$sections);
            // Hỏi cách làm, chính sách hoặc thông tin khác thì không kèm danh sách chuyến.
            if (preg_match('/'.self::TRIP_ASK.'/', $plain) && !$sections || !$answers && $this->cities($plain)) {
                $answers[] = $this->showTrips($scope);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $answers;
    }

    private function faq(string $plain): array
    {
        return array_values(array_filter(self::FAQ, fn ($pattern) => preg_match("/{$pattern}/", $plain), ARRAY_FILTER_USE_KEY));
    }

    private function asksCoupons(string $plain): bool
    {
        return (bool) preg_match('/uu dai|khuyen mai|giam gia|ma giam|voucher|coupon/', $plain);
    }

    private function sections(string $plain): array
    {
        $found = [];
        foreach (self::TOPICS as $pattern => $section) {
            if (preg_match("/{$pattern}/", $plain) && ($text = $this->{$section}())) $found[] = $text;
        }

        return $found;
    }

    private function cityPattern(string $city): string
    {
        return '(?:'.preg_quote(Str::lower(Str::ascii($city)), '/').(isset(self::ALIASES[$city]) ? '|'.self::ALIASES[$city] : '').')';
    }

    // Địa phương được nhắc trong câu hỏi, theo thứ tự xuất hiện.
    private function cities(string $plain): array
    {
        $found = [];
        foreach (DB::select('select TenDiaPhuong from DIAPHUONG') as $row) {
            if (preg_match('/\b'.$this->cityPattern($row->TenDiaPhuong).'\b/', $plain, $m, PREG_OFFSET_CAPTURE)) {
                $found[$row->TenDiaPhuong] = $m[0][1];
            }
        }
        asort($found);

        return array_keys($found);
    }

    // Ngày đi trong câu hỏi: "25/12", "ngày 25 tháng 12", "ngày 25", "hôm nay", "ngày mai".
    private function day(string $plain): ?CarbonImmutable
    {
        $today = \App\Support\TravelClock::today();
        if (preg_match('/hom nay|(sang|chieu|toi) nay/', $plain)) return $today;
        if (preg_match('/(ngay|sang|trua|chieu|toi|dem) mai\b|\bmai (di|co|con)\b/', $plain)) return $today->addDay();
        if (!preg_match('~(?<![\d/])(?!24/7)(\d{1,2})/(\d{1,2})(?:/(\d{4}))?(?![\d/])~', $plain, $m)
            && !preg_match('/(?<!\d )\bngay (\d{1,2})\b(?! dem)(?: thang (\d{1,2}))?/', $plain, $m)) return null;
        $month = (int) ($m[2] ?? $today->month);
        $year = (int) ($m[3] ?? $today->year);
        if (!checkdate($month, (int) $m[1], $year)) return null;
        $day = $today->setDate($year, $month, (int) $m[1]);
        if (!isset($m[3]) && $day < $today) $day = isset($m[2]) ? $day->addYear() : $day->addMonthNoOverflow();

        return $day;
    }

    // Mọi truy vấn công khai bên dưới chỉ chọn đúng cột được phép hiển thị. Không đọc TAIKHOAN,
    // DATLAIMATKHAU, LIENKETDANGNHAP, HANHKHACH, THANHTOAN, VE; bảng đặt ghế chỉ dùng để đếm.
    private function findTrips(string $plain, int $limit): array
    {
        $now = \App\Support\TravelClock::nowUtc()->format('Y-m-d H:i:s');
        $where = "c.TrangThai = 'Scheduled' and c.ThoiGianKhoiHanh > ? and t.HoatDong = 1 and n.HoatDong = 1";
        $bindings = [$now, $now];
        $in = function (string $column, array $values) use (&$bindings): string {
            array_push($bindings, ...$values);
            return "{$column} in (".implode(',', array_fill(0, count($values), '?')).')';
        };

        // Hai địa phương: lấy đúng chiều đi. Một địa phương: xét chữ "từ", "đi", "đến" đứng trước nó.
        $cities = $this->cities($plain);
        if (count($cities) === 2 && !preg_match('/khu hoi|hai chieu|2 chieu/', $plain)) {
            if (preg_match('/\btu '.$this->cityPattern($cities[1]).'\b/', $plain)) $cities = array_reverse($cities);
            $where .= ' and '.$in('da.TenDiaPhuong', [$cities[0]]).' and '.$in('db.TenDiaPhuong', [$cities[1]]);
        } elseif (count($cities) > 1) {
            $where .= ' and '.$in('da.TenDiaPhuong', $cities).' and '.$in('db.TenDiaPhuong', $cities);
        } elseif ($cities) {
            $city = $this->cityPattern($cities[0]);
            if (preg_match("/\\btu {$city}\\b/", $plain)) $where .= ' and '.$in('da.TenDiaPhuong', $cities);
            elseif (preg_match("/\\b(di|den|toi|ra|vao|ve) {$city}\\b/", $plain)) $where .= ' and '.$in('db.TenDiaPhuong', $cities);
            else $where .= ' and ('.$in('da.TenDiaPhuong', $cities).' or '.$in('db.TenDiaPhuong', $cities).')';
        }
        if ($day = $this->day($plain)) {
            $where .= ' and c.ThoiGianKhoiHanh >= ? and c.ThoiGianKhoiHanh < ?';
            array_push($bindings, $day->utc()->format('Y-m-d H:i:s'), $day->addDay()->utc()->format('Y-m-d H:i:s'));
        }
        $order = preg_match('/\bre (hon|nhat)\b|gia re/', $plain) ? 'c.GiaVe, c.ThoiGianKhoiHanh' : 'c.ThoiGianKhoiHanh';

        $types = array_keys(array_filter([
            'Bus' => preg_match('/xe khach|xe do|xe giuong|\bbus\b/', $plain),
            'Flight' => preg_match('/may bay|chuyen bay|ve bay/', $plain),
            'Train' => preg_match('/tau hoa|tau lua|ve tau|\btrain\b/', $plain),
        ]));
        if ($types) $where .= ' and '.$in('t.LoaiPhuongTien', $types);

        return DB::select("select t.LoaiPhuongTien, da.TenDiaPhuong as NoiDi, db.TenDiaPhuong as NoiDen,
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
            where {$where} order by {$order} limit {$limit}", $bindings);
    }

    // Bản gọn cho khách đọc: mỗi chuyến 3 dòng, tối đa 3 chuyến.
    private function showTrips(string $scope): string
    {
        $rows = $this->findTrips($scope, 4);
        if (!$rows) return 'Hiện chưa có chuyến phù hợp sắp khởi hành.';
        $lines = [];
        foreach (array_slice($rows, 0, 3) as $i => $t) {
            $vehicle = self::VEHICLES[$t->LoaiPhuongTien] ?? $t->LoaiPhuongTien;
            $provider = $this->short($t->TenNhaCungCap);
            [$date, $start] = explode(' ', $this->time($t->ThoiGianKhoiHanh));
            [$endDate, $end] = explode(' ', $this->time($t->ThoiGianDen));
            $line = ($i + 1).'. '.$this->short($t->NoiDi).' → '.$this->short($t->NoiDen)
                ."\n".(str_starts_with($provider, $vehicle) ? '' : $vehicle.' · ').$provider
                ."\n".$date.', '.$start.' - '.$end.($endDate === $date ? '' : ' ('.substr($endDate, 0, 5).')')
                ."\nTừ ".$this->money($t->GiaVe).' · Còn '.$t->GheTrong.' ghế';
            if (preg_match('/hanh ly|ky gui|xach tay/', $scope)) {
                $line .= "\nXách tay ".(float) $t->HanhLyXachTay.' kg · Ký gửi '.(float) $t->HanhLyKyGui.' kg';
            }
            $lines[] = $line;
        }
        $more = !$this->cities($scope) ? 'Bạn cho mình biết nơi đi, nơi đến và ngày đi để tìm đúng chuyến hơn nhé.'
            : (count($rows) > 3 ? 'Còn chuyến khác, bạn xem đầy đủ ở trang Tìm chuyến.' : '');

        return "Chuyến sắp tới:\n\n".implode("\n\n", $lines).($more ? "\n\n{$more}" : '');
    }

    private function showCoupons(): string
    {
        $rows = $this->findCoupons();
        if (!$rows) return 'Hiện chưa có ưu đãi nào.';
        $lines = array_map(fn ($o) => $o->MaApDung.': giảm '
            .($o->LoaiGiamGia === 'Percentage' ? (float) $o->GiaTriGiam.'%' : $this->money($o->GiaTriGiam))
            .($o->GiamToiDa ? ', tối đa '.$this->money($o->GiamToiDa) : '')
            ."\n".($o->LoaiPhuongTien ? self::VEHICLES[$o->LoaiPhuongTien] : 'Mọi phương tiện')
            .' · Đến '.substr($this->time($o->NgayKetThuc), 0, 10), array_slice($rows, 0, 4));

        return "Ưu đãi đang có:\n\n".implode("\n\n", $lines)
            .(count($rows) > 4 ? "\n\nCòn ".(count($rows) - 4).' mã khác, bạn xem ở trang Ưu đãi.' : '');
    }

    // Danh sách dài chỉ hiện 5 mục, bỏ ghi chú nội bộ và mục trùng.
    private function shorten(string $text, string $scope): string
    {
        [$title, $body] = explode("\n", $this->nearby($text, $scope, 500), 2);
        $items = array_values(array_unique(array_map(fn ($item) => preg_replace(
            ['/: Điểm (phục vụ|đón bổ sung).*$/u', '/, chính sách: .*$/u', '/ · \w+(?= \()/u', '/\((Xe khách|Máy bay|Tàu hỏa), \1 /u'],
            ['', '', '', '($1 '], $this->short($item)), explode("\n", $body))));

        return $title."\n- ".implode("\n- ", array_slice($items, 0, 5))
            .(count($items) > 5 ? "\n\nCòn nhiều mục khác, bạn hỏi kèm tên cụ thể để mình lọc giúp." : '');
    }

    // Có nhắc địa phương thì chỉ giữ các dòng của địa phương đó.
    private function nearby(string $text, string $scope, int $max): string
    {
        [$title, $body] = explode("\n", $text, 2);
        $items = explode("\n", $body);
        $match = array_filter($items, fn ($item) => Str::contains($item, $this->cities($scope)));

        return $title."\n".implode("\n", array_slice($match ?: $items, 0, $max));
    }

    private function short(string $name): string
    {
        return str_replace([' (mẫu)', 'Thành phố Hồ Chí Minh'], ['', 'TP. Hồ Chí Minh'], $name);
    }

    // Bản đầy đủ, chỉ dùng làm dữ liệu cho AI đọc.
    private function trips(string $plain, int $limit): string
    {
        return collect($this->findTrips($plain, $limit))->map(fn ($t) => implode(' | ', array_filter([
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
            from DIEMDONTRA d join DIAPHUONG p on p.MaDiaPhuong = d.MaDiaPhuong order by p.TenDiaPhuong, d.LoaiPhuongTien limit 500'),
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
            where n.HoatDong = 1 order by n.TenNhaCungCap limit 500"),
            fn ($n) => $n->TenNhaCungCap.' ('.self::VEHICLES[$n->LoaiPhuongTien].')'
                .($n->SoDienThoai ? ', điện thoại '.$n->SoDienThoai : '')
                .($n->Sao ? ', đánh giá '.round($n->Sao, 1).'/5 sao' : '')
                .($n->ChinhSach ? ', chính sách: '.Str::limit($n->ChinhSach, 300) : ''));
    }

    private function routes(): string
    {
        return $this->section('Các tuyến', DB::select('select t.TenTuyen, t.LoaiPhuongTien, t.KhoangCachKm, t.ThoiGianDuKien, n.TenNhaCungCap
            from TUYEN t join NHACUNGCAP n on n.MaNhaCungCap = t.MaNhaCungCap
            where t.HoatDong = 1 and n.HoatDong = 1 order by t.TenTuyen limit 500'),
            fn ($t) => $t->TenTuyen.' ('.self::VEHICLES[$t->LoaiPhuongTien].', '.$t->TenNhaCungCap.')'
                .($t->KhoangCachKm ? ', '.$t->KhoangCachKm.' km' : '')
                .($t->ThoiGianDuKien ? ', khoảng '.trim(($t->ThoiGianDuKien >= 60 ? intdiv($t->ThoiGianDuKien, 60).' giờ ' : '').($t->ThoiGianDuKien % 60 ? ($t->ThoiGianDuKien % 60).' phút' : '')) : ''));
    }

    private function seatTypes(): string
    {
        return $this->section('Phương tiện và loại ghế', DB::select('select n.TenNhaCungCap, p.KieuPhuongTien, g.LoaiGhe, count(*) as SoGhe
            from PHUONGTIEN p join NHACUNGCAP n on n.MaNhaCungCap = p.MaNhaCungCap join GHE g on g.MaPhuongTien = p.MaPhuongTien
            where p.HoatDong = 1 and n.HoatDong = 1
            group by p.MaPhuongTien, n.TenNhaCungCap, p.KieuPhuongTien, g.LoaiGhe limit 500'),
            fn ($g) => $g->TenNhaCungCap.': '.$g->KieuPhuongTien.', '.$g->SoGhe.' chỗ '.Str::lower(\App\Support\SeatClassLabels::label($g->LoaiGhe)));
    }

    private function findCoupons(): array
    {
        $now = \App\Support\TravelClock::nowUtc()->format('Y-m-d H:i:s');

        return DB::select('select MaApDung, TenUuDai, LoaiPhuongTien, LoaiGiamGia, GiaTriGiam, GiamToiDa, GiaTriDonToiThieu, NgayKetThuc
            from UUDAI where HoatDong = 1 and NgayBatDau <= ? and NgayKetThuc > ? limit 30', [$now, $now]);
    }

    private function coupons(): string
    {
        return collect($this->findCoupons())->map(fn ($o) => $o->MaApDung.': '.$o->TenUuDai.', giảm '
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

    // Chỉ gửi phần liên quan tới câu hỏi để không vượt hạn mức token của gói miễn phí.
    private function context(string $plain, string $scope): string
    {
        $parts = ['Hôm nay: '.\App\Support\TravelClock::nowUtc()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            'TravelBooking bán vé xe khách, máy bay và tàu hỏa. Bạn thanh toán được bằng MoMo, VNPay hoặc thẻ. Đây là cổng thử nghiệm nên không trừ tiền thật. Ghế được giữ 10 phút từ lúc bạn chọn ghế đầu tiên, và tự giữ thêm khi bạn mở mã MoMo hoặc VNPay, tối đa 30 phút.',
            'Chính sách hủy vé: '.self::CANCEL, ...array_diff($this->faq($plain), [self::CANCEL])];
        if ($this->cities($scope) || preg_match('/'.self::TRIP_ASK.'|\b(chuyen|ve|xe|tau|may bay)\b/', $plain)) {
            $trips = $this->trips($scope, self::AI_TRIPS);
            $parts[] = $trips
                ? 'CHUYẾN (tối đa '.self::AI_TRIPS." chuyến khớp câu hỏi, có thể còn chuyến khác):\n{$trips}"
                : 'CHUYẾN: hiện KHÔNG có chuyến nào sắp chạy khớp câu hỏi. Nếu khách hỏi chuyến thì nói rõ là chưa có chuyến.';
        }
        if ($this->asksCoupons($plain)) $parts[] = "ƯU ĐÃI:\n".($this->coupons() ?: 'Hiện chưa có ưu đãi nào.');

        return Str::limit(implode("\n", [...$parts, ...array_map(fn ($text) => $this->nearby($text, $scope, 60), $this->sections($plain))]), 7000);
    }
}
