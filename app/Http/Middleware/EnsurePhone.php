<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class EnsurePhone {
    public function handle(Request $r, Closure $next) {
        if ($r->user() && !$r->user()->phone && !$r->routeIs('phone.*', 'logout')) return redirect()->route('phone.form');
        return $next($r);
    }
}
