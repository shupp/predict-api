<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The queries use MySQL/MariaDB-only SQL, so the database is mocked here.
 */
class ApiTest extends TestCase
{
    private const LINE1 = '1 25544U 98067A   19167.88230324  .00001026  00000-0  25052-4 0  9991';
    private const LINE2 = '2 25544  51.6447   2.8096 0008239  56.9375 140.7966 15.51205789175202';

    private function mockTle(): void
    {
        DB::shouldReceive('select')->once()->andReturn([(object) [
            'el_set_line_0' => 'ISS (ZARYA)',
            'el_set_line_1' => self::LINE1,
            'el_set_line_2' => self::LINE2,
        ]]);
    }

    public function test_root_returns_framework_version(): void
    {
        $this->get('/')->assertOk()->assertSee($this->app->version());
    }

    public function test_list_satellites(): void
    {
        $this->get('/v2/satellites')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson([['name' => 'iss', 'id' => 25544]]);
    }

    public function test_get_satellite(): void
    {
        $this->mockTle();

        $this->get('/v2/satellites/25544?units=miles')
            ->assertOk()
            ->assertJson(['name' => 'iss', 'id' => 25544, 'units' => 'miles'])
            ->assertJsonStructure([
                'latitude', 'longitude', 'altitude', 'velocity', 'visibility',
                'footprint', 'timestamp', 'daynum', 'solar_lat', 'solar_lon',
            ]);
    }

    public function test_get_satellite_at_timestamp(): void
    {
        $tle = (object) [
            'el_set_line_0' => 'ISS (ZARYA)',
            'el_set_line_1' => self::LINE1,
            'el_set_line_2' => self::LINE2,
        ];
        // The TLE nearest to the requested time must be looked up
        DB::shouldReceive('select')->once()
            ->withArgs(fn ($query, $bindings) => $bindings === [25544, 1560719431])
            ->andReturn([$tle]);

        $data = $this->get('/v2/satellites/25544?timestamp=1560719431')
            ->assertOk()
            ->assertJson(['timestamp' => 1560719431])
            ->json();

        $this->assertEqualsWithDelta(2458651.38230, $data['daynum'], 0.00001);
        $this->assertEqualsWithDelta(-14.020, $data['latitude'], 0.01);
        $this->assertEqualsWithDelta(-28.335, $data['longitude'], 0.01);
        // In mid June the sun is overhead near the Tropic of Cancer
        $this->assertEqualsWithDelta(23.4, $data['solar_lat'], 0.1);
    }

    public function test_out_of_range_timestamp_is_rejected(): void
    {
        foreach (['-5', '4294967295', '1e30'] as $timestamp) {
            $this->get("/v2/satellites/25544?timestamp=$timestamp")
                ->assertBadRequest()
                ->assertExactJson(['status' => 'error', 'message' => 'invalid timestamp']);
        }
    }

    public function test_get_tle_as_json(): void
    {
        $this->mockTle();

        $this->get('/v2/satellites/25544/tle')
            ->assertOk()
            ->assertJson([
                'tle_timestamp' => 1560719431,
                'line1' => self::LINE1,
                'line2' => self::LINE2,
            ]);
    }

    public function test_get_tle_as_text(): void
    {
        $this->mockTle();

        $response = $this->get('/v2/satellites/25544/tle?format=text')->assertOk();

        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(self::LINE1."\n".self::LINE2."\n", $response->getContent());
    }

    public function test_unknown_satellite_is_404(): void
    {
        $this->get('/v2/satellites/1')->assertNotFound();
        $this->get('/v2/satellites/1/tle')->assertNotFound();

        // Handled by the controller: a CSRF failure would be a 419.
        $this->post('/v2/satellites/1/tle/refresh')->assertNotFound();
    }

    public function test_coordinates(): void
    {
        DB::shouldReceive('select')->once()
            ->withArgs(fn ($query, $bindings) => $bindings === ['-122.466157', '37.770061'])
            ->andReturn([(object) ['tzid' => 'America/Los_Angeles']]);

        $this->get('/v2/coordinates/37.770061,-122.466157')
            ->assertOk()
            ->assertJson([
                'latitude' => '37.770061',
                'longitude' => '-122.466157',
                'timezone_id' => 'America/Los_Angeles',
                'country_code' => 'US',
            ]);
    }

    public function test_invalid_coordinates(): void
    {
        $this->get('/v2/coordinates/abc,1')
            ->assertBadRequest()
            ->assertExactJson(['status' => 'error', 'message' => 'invalid coordinates']);
    }

    public function test_healthcheck_is_ok_once_timezones_are_loaded(): void
    {
        DB::shouldReceive('select')->once()->andReturn([(object) ['count' => 430]]);

        $this->get('/v2/healthcheck')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_healthcheck_reports_not_ready_while_loading(): void
    {
        DB::shouldReceive('select')->once()->andReturn([(object) ['count' => 429]]);

        $this->get('/v2/healthcheck')
            ->assertExactJson(['status' => 'error', 'message' => 'db not ready']);
    }

    public function test_healthcheck_reports_db_error(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new \PDOException('down'));

        $this->get('/v2/healthcheck')
            ->assertExactJson(['status' => 'error', 'message' => 'db error']);
    }

    public function test_any_origin_is_allowed(): void
    {
        $this->get('/v2/satellites', ['Origin' => 'http://example.test'])
            ->assertHeader('Access-Control-Allow-Origin', '*');

        $this->options('/v2/satellites', [], [
            'Origin' => 'http://example.test',
            'Access-Control-Request-Method' => 'GET',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_framework_storage_routes_are_disabled(): void
    {
        $this->get('/storage/anything')->assertNotFound();
        $this->put('/storage/anything')->assertNotFound();
    }
}
