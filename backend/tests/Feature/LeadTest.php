<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Иван Петров',
            'contact' => '@ivan',
            'message' => 'Нужна помощь с API',
            'service' => 'Бэкенд и серверы',
        ], $override);
    }

    public function test_it_stores_a_lead(): void
    {
        $response = $this->post('/lead', $this->payload(), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertSee('Заявка принята');
        $this->assertDatabaseHas('leads', [
            'name' => 'Иван Петров',
            'contact' => '@ivan',
            'message' => 'Нужна помощь с API',
        ]);
    }

    public function test_validation_errors_are_shown(): void
    {
        $response = $this->post('/lead', ['name' => ''], ['Origin' => 'http://localhost']);

        $response->assertStatus(422)->assertSee('Заполните поле');
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_honeypot_is_silently_ignored(): void
    {
        $response = $this->post('/lead', $this->payload(['website' => 'https://spam.example']), ['Origin' => 'http://localhost']);

        $response->assertOk()->assertSee('Заявка принята');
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
