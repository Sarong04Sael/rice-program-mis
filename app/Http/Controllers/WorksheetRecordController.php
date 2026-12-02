<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorksheetRecordRequest;
use App\Http\Requests\UpdateWorksheetRecordRequest;
use App\Models\Worksheet;
use App\Models\WorksheetRecord;
use App\Support\DashboardCache;
use Illuminate\Support\Facades\DB;

class WorksheetRecordController extends Controller
{
    public function store(StoreWorksheetRecordRequest $request, Worksheet $worksheet)
    {
        if ($worksheet->isArchived()) {
            return back()->with('error', 'Restore the worksheet before adding records.');
        }

        $columnIds = $worksheet->columns()->pluck('id')->all();
        $values = $request->validated('values');

        DB::transaction(function () use ($worksheet, $columnIds, $values) {
            $record = $worksheet->records()->create([
                'position' => ((int) $worksheet->records()->max('position')) + 1,
            ]);

            foreach ($columnIds as $columnId) {
                $value = $values[$columnId] ?? $values[(string) $columnId] ?? null;

                if ($value === null || trim((string) $value) === '') {
                    continue;
                }

                $record->cells()->create([
                    'column_id' => $columnId,
                    'value' => (string) $value,
                ]);
            }
        });

        DashboardCache::invalidate();

        return $this->backToWorksheet($worksheet, 'Record added.');
    }

    public function update(UpdateWorksheetRecordRequest $request, WorksheetRecord $record)
    {
        $worksheet = $record->worksheet;
        $columnIds = $worksheet->columns()->pluck('id')->all();
        $values = $request->validated('values');

        DB::transaction(function () use ($record, $columnIds, $values) {
            foreach ($columnIds as $columnId) {
                $value = $values[$columnId] ?? $values[(string) $columnId] ?? null;

                if ($value === null || trim((string) $value) === '') {
                    $record->cells()->where('column_id', $columnId)->delete();

                    continue;
                }

                $record->cells()->updateOrCreate(
                    ['column_id' => $columnId],
                    ['value' => (string) $value]
                );
            }

            $record->cells()
                ->whereNotIn('column_id', $columnIds)
                ->delete();
        });

        return $this->backToWorksheet($worksheet, 'Record updated.');
    }

    public function destroy(WorksheetRecord $record)
    {
        $worksheet = $record->worksheet;

        $record->delete();
        DashboardCache::invalidate();

        return $this->backToWorksheet($worksheet, 'Record deleted.');
    }

    private function backToWorksheet(Worksheet $worksheet, ?string $message = null)
    {
        $redirect = redirect()->route('programs.show', [
            'program' => $worksheet->program_id,
            'worksheet' => $worksheet->id,
        ]);

        return $message ? $redirect->with('success', $message) : $redirect;
    }
}
