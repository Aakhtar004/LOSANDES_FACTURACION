<?php

namespace App\Http\Controllers;

use App\Models\Log;

class LogController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $logs = Log::with('usuario')->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('tipo','like','%'.$request->q.'%')->orWhere('mensaje','like','%'.$request->q.'%')))->latest()->paginate(20)->withQueryString();

        return view('logs.index', compact('logs'));
    }
}
