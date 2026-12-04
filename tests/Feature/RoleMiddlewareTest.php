<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    public function test_user_with_required_role_is_allowed(): void
    {
        $request = Request::create('/nasabah/dashboard');
        $request->setUserResolver(fn () => new User(['role' => 'nasabah', 'status' => 'aktif']));

        $response = (new RoleMiddleware)->handle(
            $request,
            fn () => response('allowed'),
            'nasabah',
        );

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_user_without_required_role_is_forbidden(): void
    {
        $request = Request::create('/admin/dashboard');
        $request->setUserResolver(fn () => new User(['role' => 'nasabah', 'status' => 'aktif']));

        $this->expectException(HttpException::class);

        (new RoleMiddleware)->handle(
            $request,
            fn () => response('allowed'),
            'admin',
        );
    }

    public function test_inactive_user_with_required_role_is_forbidden(): void
    {
        $request = Request::create('/petugas/dashboard');
        $request->setUserResolver(fn () => new User(['role' => 'petugas', 'status' => 'nonaktif']));

        $this->expectException(HttpException::class);

        (new RoleMiddleware)->handle(
            $request,
            fn () => response('allowed'),
            'petugas',
        );
    }
}
