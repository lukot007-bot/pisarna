<?php

namespace App\Http\Controllers;

use App\Services\Import\ExcelWorkbookParser;
use App\Services\Import\ImportApplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportController extends Controller
{
    private const DIR = 'import';

    public function create()
    {
        return view('import.create');
    }

    public function upload(Request $request, ExcelWorkbookParser $parser)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:20480']], [], ['file' => 'datoteka']);

        try {
            $parsed = $parser->parse($request->file('file')->getRealPath());
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Datoteke ni bilo mogoče prebrati: '.$e->getMessage()]);
        }

        $token = Str::random(32);
        Storage::disk('local')->put(self::DIR."/{$token}.json", json_encode($parsed, JSON_UNESCAPED_UNICODE));
        $request->session()->put('import.token', $token);

        return redirect()->route('import.preview');
    }

    public function preview(Request $request)
    {
        $parsed = $this->load($request);
        if (! $parsed) {
            return redirect()->route('import.create');
        }

        return view('import.preview', ['parsed' => $parsed]);
    }

    public function confirm(Request $request, ImportApplier $applier)
    {
        $parsed = $this->load($request);
        if (! $parsed) {
            return redirect()->route('import.create');
        }

        $result = $applier->apply($parsed, $request->only(['customers', 'price_items']));

        Storage::disk('local')->delete(self::DIR.'/'.$request->session()->pull('import.token').'.json');

        return redirect()->route('price-items.index')
            ->with('status', "Uvoz končan: {$result['customers']} naročnikov, {$result['price_items']} postavk cenika.");
    }

    private function load(Request $request): ?array
    {
        $token = $request->session()->get('import.token');
        if (! $token || ! preg_match('/^[A-Za-z0-9]{32}$/', $token) || ! Storage::disk('local')->exists(self::DIR."/{$token}.json")) {
            return null;
        }

        return json_decode(Storage::disk('local')->get(self::DIR."/{$token}.json"), true);
    }
}
