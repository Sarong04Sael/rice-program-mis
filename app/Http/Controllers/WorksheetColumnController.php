<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorksheetColumnRequest;
use App\Http\Requests\UpdateWorksheetColumnRequest;
use App\Models\Worksheet;
use App\Models\WorksheetColumn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorksheetColumnController extends Controller
{
    public function store(StoreWorksheetColumnRequest $request, Worksheet $worksheet)
    {
        if ($worksheet->isArchived()) {
            return back()->with('error', 'Restore the worksheet before changing its columns.');
        }

        $nextPosition = ((int) $worksheet->columns()->max('position')) + 1;

        $worksheet->columns()->create([
            'name' => $request->validated('name'),
            'type' => $request->validated('type'),
            'position' => $nextPosition,
        ]);

        return $this->backToWorksheet($worksheet, 'Column added.');
    }

    public function update(UpdateWorksheetColumnRequest $request, WorksheetColumn $column)
    {
        $column->update([
            'name' => $request->validated('name'),
            'type' => $request->validated('type', $column->type),
        ]);

        return $this->backToWorksheet($column->worksheet, 'Column updated.');
    }

    public function move(Request $request, WorksheetColumn $column)
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $worksheet = $column->worksheet;
        $columns = $worksheet->columns()->get()->values();

        $index = $columns->search(fn (WorksheetColumn $item) => $item->id === $column->id);
        $target = $validated['direction'] === 'up' ? $index - 1 : $index + 1;

        if ($index === false || $target < 0 || $target >= $columns->count()) {
            return $this->backToWorksheet($worksheet);
        }

        DB::transaction(function () use ($columns, $index, $target) {
            foreach ($columns as $position => $item) {
                if ((int) $item->position !== $position) {
                    $item->update(['position' => $position]);
                }
            }

            $columns[$index]->update(['position' => $target]);
            $columns[$target]->update(['position' => $index]);
        });

        return $this->backToWorksheet($worksheet, 'Column order updated.');
    }

    public function destroy(WorksheetColumn $column)
    {
        $worksheet = $column->worksheet;

        $column->delete();

        return $this->backToWorksheet($worksheet, 'Column and its cell values were deleted.');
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
