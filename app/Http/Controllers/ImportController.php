<?php

namespace App\Http\Controllers;

use App\Models\LegacyImport;
use App\Services\LegacyWorkbookImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ImportController extends Controller
{
    public function index(LegacyWorkbookImportService $service)
    {
        return view('imports.index', [
            'profiles' => $service->profiles(),
            'imports' => LegacyImport::latest()->paginate(15),
        ]);
    }

    public function analyze(Request $request, LegacyWorkbookImportService $service)
    {
        $request->validate([
            'profile' => ['required', Rule::in(array_keys($service->profiles()))],
            'workbook' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:25600'],
        ]);

        $path = $request->file('workbook')->store('imports', 'local');
        $import = LegacyImport::create([
            'profile' => $request->profile,
            'original_name' => $request->file('workbook')->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'ANALYZING',
            'created_by' => $request->user()->id,
        ]);

        try {
            $analysis = $service->analyze(Storage::disk('local')->path($path), $request->profile);
            $import->update([
                'status' => $analysis['rows_error'] > 0 ? 'ANALYZED WITH ERRORS' : 'VALIDATED',
                'rows_detected' => $analysis['rows_detected'],
                'rows_valid' => $analysis['rows_valid'],
                'rows_warning' => $analysis['rows_warning'],
                'rows_error' => $analysis['rows_error'],
                'analysis' => $analysis,
            ]);
        } catch (\Throwable $exception) {
            $import->update(['status' => 'FAILED', 'error_report' => [['message' => $exception->getMessage()]]]);

            return back()->withErrors(['workbook' => $exception->getMessage()]);
        }

        return redirect()->route('imports.show', $import);
    }

    public function show(LegacyImport $import)
    {
        return view('imports.show', compact('import'));
    }

    public function commit(LegacyImport $import, LegacyWorkbookImportService $service)
    {
        abort_unless($import->status === 'VALIDATED' && $import->rows_error === 0, 422, 'Import must pass validation first.');
        $result = $service->commit($import);

        return redirect()->route('imports.show', $import)->with(
            'success',
            "Import completed: {$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped."
        );
    }
}
