<?php

use Illuminate\Support\Facades\{Auth, DB, Route, URL};
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Contracts\Http\Kernel;

final class VisitorDatabase
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('database.connections.sqlite.database') === '/tmp/meridian-template.sqlite'
            && config('database.default') === 'sqlite' && config('session.driver') === 'file', 503);

        if (config('session.secure')) {
            $request->server->set('HTTPS', 'on');
            URL::forceScheme('https');
        }
        $session = $request->session();
        $key = $session->get('visitor');
        $file = '/tmp/meridian-visitors/'.$key.'.sqlite';
        if (!$key || !is_file($file)) {
            if ($key) {
                $session->invalidate();
                return Inertia\Inertia::location('/demo');
            }
            if (!$request->is('demo')) {
                return Inertia\Inertia::location('/demo');
            }
            if ($request->isMethod('POST')) {
                $key = bin2hex(random_bytes(24));
                $file = '/tmp/meridian-visitors/'.$key.'.sqlite';
                abort_if(count(glob('/tmp/meridian-visitors/*.sqlite')) >= 400, 503);
                copy('/tmp/meridian-template.sqlite', $file);
                $session->put('visitor', $key);
            }
        }
        if ($key && is_file($file)) {
            touch($file);
            config(['database.connections.sqlite.database' => $file]);
            DB::purge('sqlite');
            DB::statement('PRAGMA max_page_count=1024');
        }
        if ($request->is('login', 'register', 'forgot-password', 'reset-password*', 'verify-email*', 'email/*')) {
            return Inertia\Inertia::location('/demo');
        }
        if ($request->allFiles()) {
            return back()->withErrors(['image' => 'File uploads are disabled in the public demo.']);
        }
        if ($request->is('profile', 'password') && !$request->isMethod('GET')) {
            return back()->withErrors(['email' => 'Demo identities are fixed.', 'password' => 'Demo identities are fixed.']);
        }
        if ($request->is('user/*') && !$request->isMethod('GET') && (int) $request->segment(2) <= 3) {
            return back()->withErrors(['email' => 'Use a new account to try edits.', 'account' => 'Demo identities are fixed.']);
        }
        Inertia\Inertia::share('demo', true);
        return $next($request);
    }
}

app(Kernel::class)->addToMiddlewarePriorityAfter(StartSession::class, VisitorDatabase::class);
app('router')->pushMiddlewareToGroup('web', VisitorDatabase::class);
Route::get('/demo', fn () => response()->view('demo')->header('Cache-Control', 'no-store'))->name('demo');
Route::post('/demo', function (Request $request) {
    $role = $request->validate(['role' => 'required|in:admin,manager,employee'])['role'];
    $user = App\Models\User::where('email', $role.'@example.test')->where('role', $role)->firstOrFail();
    Auth::login($user);
    $request->session()->regenerate();
    return redirect('/dashboard');
})->middleware('throttle:30,1');
