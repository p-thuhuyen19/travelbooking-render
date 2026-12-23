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
            $this->assertStringContainsString('không có chính sách hoàn, hủy vé', $this->ask($question), $question);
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
        Http::assertSent(fn ($r) => str_contains($text = $r['systemInstruction']['parts'][0]['text'], 'CHUYẾN:')
            && str_contains($text, 'KHÔNG có chính sách hoàn, hủy vé'));
    }

    public function test_gemini_error_falls_back_to_local_answer(): void
    {
        config(['chatbot.key' => 'test']);
        Http::fake(['*' => Http::response([], 429)]);
        $this->assertStringContainsString('/quen-mat-khau', $this->ask('quên mật khẩu'));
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
}
