<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/client-ip', fn (Request $request): string => (string) $request->ip());
});

it('uses the client IP forwarded by Cloudflare', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '172.64.0.1'])
        ->withHeader('X-Forwarded-For', '203.0.113.9')
        ->get('/_test/client-ip')
        ->assertOk()
        ->assertSee('203.0.113.9');
});

it('ignores forwarded headers from an untrusted peer', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->withHeader('X-Forwarded-For', '203.0.113.9')
        ->get('/_test/client-ip')
        ->assertOk()
        ->assertSee('198.51.100.7');
});
