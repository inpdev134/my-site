<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'lead_type' => 'it',
            'name' => 'Иван Петров',
            'contact' => '@ivan',
            'service' => 'Бэкенд и серверы',
            'message' => 'Нужна помощь с API',
            'consent' => '1',
        ], $override);
    }

    public function test_it_stores_an_it_lead(): void
    {
        $response = $this->post('/lead', $this->payload(), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertSee('Заявка принята');
        $this->assertDatabaseHas('leads', [
            'lead_type' => 'it',
            'name' => 'Иван Петров',
            'contact' => '@ivan',
            'message' => 'Нужна помощь с API',
        ]);
    }

    public function test_it_stores_a_tutoring_lead_separately(): void
    {
        $response = $this->post('/lead', $this->payload([
            'lead_type' => 'tutoring',
            'service' => 'Старшеклассникам (ОГЭ/ЕГЭ)',
            'audience' => '10 класс',
            'format' => 'online',
            'message' => 'Подтянуть информатику',
        ]), ['Origin' => 'http://localhost']);

        $response->assertOk();
        $this->assertDatabaseHas('leads', [
            'lead_type' => 'tutoring',
            'audience' => '10 класс',
            'format' => 'online',
            'message' => 'Подтянуть информатику',
        ]);
    }

    public function test_validation_errors_are_shown(): void
    {
        $response = $this->post('/lead', ['name' => ''], ['Origin' => 'http://localhost']);

        $response->assertStatus(422)->assertSee('Заполните поле');
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_invalid_lead_type_is_rejected(): void
    {
        $response = $this->post('/lead', $this->payload(['lead_type' => 'other']), ['Origin' => 'http://localhost']);

        $response->assertStatus(422);
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_honeypot_is_silently_ignored(): void
    {
        $response = $this->post('/lead', $this->payload(['website' => 'https://spam.example']), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertSee('Заявка принята');
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_call_notice_shown_when_contact_is_phone(): void
    {
        $response = $this->post('/lead', $this->payload(['contact' => '+7 915 694-46-91']), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertSee('Поступит звонок с номера +7 (915) ***–*6–91');
        $this->assertDatabaseHas('leads', ['contact' => '+7 915 694-46-91']);
    }

    public function test_call_notice_not_shown_when_contact_is_not_phone(): void
    {
        $response = $this->post('/lead', $this->payload(['contact' => '@ivan']), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertDontSee('Поступит звонок с номера');
    }

    public function test_it_requires_consent(): void
    {
        $response = $this->post('/lead', $this->payload(['consent' => null]), ['Origin' => 'http://localhost']);

        $response->assertStatus(422)->assertSee('Необходимо согласие на обработку персональных данных');
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_wrong_origin_is_rejected(): void
    {
        $response = $this->post('/lead', $this->payload(), ['Origin' => 'https://evil.example']);

        $response->assertForbidden();
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_rate_limit_blocks_the_fourth_attempt(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/lead', $this->payload(['contact' => "user{$i}@example.com"]), ['Origin' => 'http://localhost'])
                ->assertOk();
        }

        $this->post('/lead', $this->payload(), ['Origin' => 'http://localhost'])
            ->assertStatus(429)
            ->assertSee('Слишком много попыток');
    }
}
