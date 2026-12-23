<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChonGheTest extends TestCase
{
    public static function journeys(): array
    {
        $cases = [];
        foreach (['xe-khach', 'tau-hoa', 'may-bay'] as $type) {
            foreach (['0', '1'] as $roundTrip) {
                $cases[$type.'-'.$roundTrip] = [$type, $roundTrip];
            }
        }
        return $cases;
    }

    private function url(string $type, string $roundTrip = '0'): string
    {
        return '/chon-ghe/'.$type.'?'.http_build_query([
            'khu_hoi' => $roundTrip, 'ngay_di' => '2027-01-20', 'ngay_ve' => '2027-01-25',
        ]);
    }

    #[DataProvider('journeys')]
    public function test_all_six_screens_render(string $type, string $roundTrip): void
    {
        $this->get($this->url($type, $roundTrip))
            ->assertOk()->assertViewIs('chon-ghe.khung_chon_ghe')
            ->assertSee('id="cg-config"', false)->assertSee('id="cg-continue-form"', false)
            ->assertViewHas('luot', fn ($legs) => count($legs) === ($roundTrip === '1' ? 2 : 1));
    }

    #[DataProvider('journeys')]
    public function test_valid_choices_are_saved_in_session(string $type, string $roundTrip): void
    {
        $choice = ['ghe' => $type === 'may-bay' ? '1A' : '01', 'toa' => $type === 'tau-hoa' ? 2 : 0];
        $choices = array_fill(0, $roundTrip === '1' ? 2 : 1, $choice);
        $this->post($this->url($type, $roundTrip), ['chon' => $choices])
            ->assertRedirect()->assertSessionHasNoErrors()
            ->assertSessionHas('chon_ghe.chon', $choices);
    }

    public function test_round_trip_requires_both_legs(): void
    {
        $this->postJson($this->url('xe-khach', '1'), ['chon' => [['ghe' => '01', 'toa' => 0]]])
            ->assertUnprocessable()->assertJsonValidationErrors('chon');
    }

    public function test_occupied_seats_and_closed_coach_are_rejected(): void
    {
        foreach ([['xe-khach', '02', 0], ['tau-hoa', '03', 2], ['tau-hoa', '02', 3], ['tau-hoa', '01', 7], ['may-bay', '2A', 0]] as [$type, $seat, $coach]) {
            $this->postJson($this->url($type), ['chon' => [['ghe' => $seat, 'toa' => $coach]]])
                ->assertUnprocessable()->assertJsonValidationErrors('chon');
        }
        $this->assertFalse(session()->has('chon_ghe'));
    }

    public function test_seat_availability_depends_on_coach(): void
    {
        $this->post($this->url('tau-hoa'), ['chon' => [['ghe' => '02', 'toa' => 2]]])
            ->assertSessionHasNoErrors()->assertSessionHas('chon_ghe.chon.0.ghe', '02');
        $this->post($this->url('tau-hoa'), ['chon' => [['ghe' => '03', 'toa' => 3]]])
            ->assertSessionHasNoErrors()->assertSessionHas('chon_ghe.chon.0.ghe', '03');
    }

    public function test_round_trip_total_includes_both_legs(): void
    {
        foreach (['xe-khach' => '560.000 đ', 'tau-hoa' => '700.000 đ', 'may-bay' => '1.900.000 đ'] as $type => $total) {
            $this->get($this->url($type, '1'))->assertOk()->assertSee($total);
        }
    }

    public function test_return_cannot_be_before_departure(): void
    {
        $this->getJson('/chon-ghe/xe-khach?khu_hoi=1&ngay_di=2027-01-25&ngay_ve=2027-01-20')
            ->assertUnprocessable()->assertJsonValidationErrors('ngay_ve');
    }

    public function test_one_way_does_not_need_return_date(): void
    {
        $this->get('/chon-ghe/xe-khach?ngay_di=2027-01-20')->assertOk()
            ->assertViewHas('luot', fn ($legs) => count($legs) === 1 && $legs[0]['ngay'] === '2027-01-20');
    }
}
