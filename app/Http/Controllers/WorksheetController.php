<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorksheetRequest;
use App\Http\Requests\UpdateWorksheetRequest;
use App\Models\Program;
use App\Models\Worksheet;
use App\Support\DashboardCache;

class WorksheetController extends Controller
{
    public function store(StoreWorksheetRequest $request, Program $program)
    {
        if ($program->isArchived()) {
            return back()->with('error', 'Restore the program before adding worksheets.');
        }

        $nextPosition = ((int) $program->worksheets()->max('position')) + 1;

        $worksheet = $program->worksheets()->create([
            ...$request->validated(),
            'position' => $nextPosition,
            'created_by' => $request->user()->id,
        ]);

        DashboardCache::invalidate();

        return redirect()
            ->route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id])
            ->with('success', 'Worksheet created. Add columns to begin entering records.');
    }

    public function show(Worksheet $worksheet)
    {
        return redirect()->route('programs.show', [
            'program' => $worksheet->program_id,
            'worksheet' => $worksheet->id,
        ]);
    }

    public function update(UpdateWorksheetRequest $request, Worksheet $worksheet)
    {
        $worksheet->update($request->validated());

        return redirect()
            ->route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ])
            ->with('success', 'Worksheet details updated.');
    }

    public function archive(Worksheet $worksheet)
    {
        $programId = $worksheet->program_id;

        if (! $worksheet->isArchived()) {
            $worksheet->update(['archived_at' => now()]);
            DashboardCache::invalidate();
        }

        $next = Worksheet::query()
            ->where('program_id', $programId)
            ->whereNull('archived_at')
            ->orderBy('position')
            ->orderBy('id')
            ->first();

        return redirect()
            ->route('programs.show', [
                'program' => $programId,
                'worksheet' => $next?->id,
            ])
            ->with('success', 'Worksheet archived. Its records were kept.');
    }

    public function restore(Worksheet $worksheet)
    {
        if ($worksheet->isArchived()) {
            $worksheet->update(['archived_at' => null]);
            DashboardCache::invalidate();
        }

        return redirect()
            ->route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ])
            ->with('success', 'Worksheet restored.');
    }

    public function destroy(Worksheet $worksheet)
    {
        $programId = $worksheet->program_id;

        $worksheet->delete();
        DashboardCache::invalidate();

        $next = Worksheet::query()
            ->where('program_id', $programId)
            ->whereNull('archived_at')
            ->orderBy('position')
            ->orderBy('id')
            ->first();

        return redirect()
            ->route('programs.show', [
                'program' => $programId,
                'worksheet' => $next?->id,
            ])
            ->with('success', 'Worksheet and its records were deleted.');
    }
}
