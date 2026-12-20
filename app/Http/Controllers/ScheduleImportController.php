<?php

namespace App\Http\Controllers;

use App\Services\ScheduleImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ScheduleImportController extends Controller
{
    public function __construct(private ScheduleImportService $importer) {}

    public function index()
    {
        Gate::authorize('import-schedules');

        return view('admin.import', ['result' => null]);
    }

    public function import(Request $request)
    {
        Gate::authorize('import-schedules');

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [], ['file' => 'berkas CSV']);

        $csv = file_get_contents($request->file('file')->getRealPath());
        $result = $this->importer->import((string) $csv);

        return view('admin.import', ['result' => $result]);
    }
}