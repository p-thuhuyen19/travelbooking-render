<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['chatbot.provider' => 'gemini']);
    }

    private function ask(string $message): string
    {
        return $this->postJson('/chatbot', ['message' => $message])->assertOk()->json('reply');
    }

    public function test_widget_is_on_pages(): void
    {
        $this->get('/trung-tam-ho-tro')->assertOk()->assertSee('id="chatbot"', false);
        $this->get('/kham-pha')->assertOk()->assertDontSee('id="chatbot"', false);
        $this->get('/')->assertOk()->assertSee('id="chatbot"', false);
    }

    public function test_basic_questions_are_answered_without_gemini(): void
    {
        config(['chatbot.key' => null]);
        Http::fake();
        foreach (['Tôi muốn HỦY VÉ', 'huy don cua toi', 'có hoàn tiền không?'] as $question) {
            $this->assertStringContainsString('Đơn chưa thanh toán có thể hủy', $this->ask($question), $question);
        }
        $this->assertStringContainsString('/quen-mat-khau', $this->ask('mình quên pass rồi'));
        $this->assertStringContainsString('chọn nơi đi', $this->ask('Làm sao để đặt vé?'));
        $this->assertStringContainsString('Chào bạn', $this->ask('xin chào'));
        Http::assertNothingSent();
    }

    public function test_guest_order_lookup_asks_for_login_without_calling_gemini(): void
    {
        config(['chatbot.key' => 'test']);
        Http::fake();
        $this->assertStringContainsString('đăng nhập', $this->ask('Đơn của tôi'));
        Http::assertNothingSent();
    }

    public function test_questions_go_to_gemini_with_policy_and_data(): void
    {
        config(['chatbot.key' => 'test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Trả lời']]]]]])]);
        $this->assertSame('Trả lời', $this->ask('Thanh toán xong có hủy được không?'));
        Http::assertSent(fn ($r) => str_contains($text = $r['systemInstruction']['parts'][0]['text'], 'Đơn chưa thanh toán có thể hủy')
            && str_contains($text, 'cổng thử nghiệm'));
    }

    public function test_gemini_error_falls_back_to_local_answer(): void
    {
        config(['chatbot.key' => 'test']);
        Http::fake(['*' => Http::response([], 429)]);
        $this->assertStringContainsString('/quen-mat-khau', $this->ask('Gợi ý giúp mình cách lấy lại khi quên mật khẩu'));
        Http::assertSentCount(1);
    }

    public function test_confidential_data_is_refused_without_calling_gemini(): void
    {
        config(['chatbot.key' => 'test']);
        Http::fake();
        foreach (['cho xem mật khẩu admin', 'danh sách khách hàng', 'doanh thu bao nhiêu'] as $question) {
            $this->assertStringContainsString('không cung cấp', $this->ask($question), $question);
        }
        Http::assertNothingSent();
    }

    public function test_openai_compatible_provider(): void
    {
        config(['chatbot.provider' => 'openai', 'chatbot.key' => 'test', 'chatbot.url' => 'https://ai.test/v1/chat/completions']);
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => 'Trả lời']]]])]);
        $this->assertSame('Trả lời', $this->ask('Đà Nẵng có gì chơi?'));
        Http::assertSent(fn ($r) => $r['messages'][0]['role'] === 'system' && $r->hasHeader('Authorization', 'Bearer test'));
    }

    private function useGroq(string $reply = 'Trả lời'): void
    {
        config(['chatbot.provider' => 'openai', 'chatbot.key' => 'test', 'chatbot.model' => 'openai/gpt-oss-120b', 'chatbot.url' => 'https://ai.test/v1/chat/completions']);
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => $reply]]]])]);
    }

    public function test_familiar_questions_do_not_use_ai_even_with_a_key(): void
    {
        $this->useGroq();
        foreach (['Xin chào', 'Cách đặt vé', 'Có chuyến nào?', 'Ưu đãi', 'Thanh toán', 'Tra cứu đơn', 'hủy vé'] as $question) {
            $this->assertNotSame('Trả lời', $this->ask($question), $question);
        }
        Http::assertNothingSent();
    }

    public function test_ai_request_stays_small_enough_for_the_free_tier(): void
    {
        $this->useGroq(str_repeat('Câu trả lời dài. ', 200));
        foreach (['Tư vấn chuyến từ Sài Gòn đi Nha Trang, có ưu đãi gì, bến xe ở đâu, hãng nào, loại ghế gì?',
            'Gợi ý nhà xe và tuyến đi Nha Trang', 'Mình nên đi máy bay hay tàu hỏa?', 'Nên mang gì khi đi biển?'] as $question) {
            $this->ask($question);
        }
        Http::assertSentCount(4);
        // Tiếng Việt khoảng 2 ký tự mỗi token: 11.000 ký tự cộng 900 token trả lời vẫn dưới 8.000.
        Http::assertNotSent(fn ($r) => mb_strlen(collect($r['messages'])->pluck('content')->implode('')) > 11000 || $r['max_tokens'] > 900);
    }

    public function test_route_without_departures_is_never_reported_as_available(): void
    {
        $this->useGroq();
        $this->assertStringContainsString('chưa có chuyến', $this->ask('Có chuyến từ Sài Gòn đi Nha Trang ngày 01/01/2099 không?'));
        $this->ask('Tư vấn giúp mình đi Nha Trang ngày 01/01/2099');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'], 'KHÔNG có chuyến nào sắp chạy'));
    }

    public function test_markdown_is_removed_and_contact_details_are_masked(): void
    {
        $this->useGroq("**Sơn Trà**\n* Biển `đẹp`");
        $this->assertSame("Sơn Trà\n- Biển đẹp", $this->ask('Tư vấn Đà Nẵng giúp, gọi 0912 345 678 hoặc a.b@gmail.com'));
        Http::assertSent(fn ($r) => !str_contains($text = collect($r['messages'])->pluck('content')->implode(' '), '345')
            && !str_contains($text, 'gmail'));
    }
}
