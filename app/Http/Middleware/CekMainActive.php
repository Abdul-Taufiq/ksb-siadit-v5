<?php

namespace App\Http\Middleware;

use App\Models\Cabang;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekMainActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $cabang = Cabang::where('id_cabang', 30)->first();
        if ($cabang->kode_cabang !== 'ON' && $cabang->cabang !== 'ON') {
            # code...
            abort(503);
        }
        return $next($request);
    }
}
