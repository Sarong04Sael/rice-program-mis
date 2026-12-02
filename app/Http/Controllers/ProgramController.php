<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProgramRequest;
use App\Http\Requests\UpdateProgramRequest;
use App\Models\Program;
use App\Models\SystemLog;
use App\Models\Worksheet;
use App\Support\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $showArchived = $request->boolean('archived');

        $programs = Program::query()
            ->with('creator')
            ->when(
                $showArchived,
                fn ($query) => $query->whereNotNull('archived_at'),
                fn ($query) => $query->whereNull('archived_at')
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $like = '%'.$search.'%';
                    $sub->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->withCount([
                'worksheets as worksheets_count' => fn ($query) => $query->whereNull('archived_at'),
                'records as records_count' => fn ($query) => $query->whereHas('worksheet', fn ($w) => $w->whereNull('archived_at')),
            ])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $trashedCount = 0;
        if (Auth::user()?->isAdmin()) {
            try {
                $trashedCount = Program::onlyTrashed()->count();
            } catch (\Throwable $e) {
                $trashedCount = 0;
            }
        }

        return view('programs.index', compact('programs', 'search', 'showArchived', 'trashedCount'));
    }

    public function create()
    {
        return view('programs.create');
    }

    public function store(StoreProgramRequest $request)
    {
        $program = Program::create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'created_by' => $request->user()->id,
        ]);

        DashboardCache::invalidate();
        $this->log('Created program.', 'Programs', 'Created program "'.$program->name.'".');

        return redirect()
            ->route('programs.show', $program)
            ->with('success', 'Program created. Add a worksheet to start managing records.');
    }

    public function show(Request $request, Program $program)
    {
        $program->load('creator');

        $worksheets = $program->worksheets()
            ->whereNull('archived_at')
            ->withCount('records')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $archivedWorksheets = $program->worksheets()
            ->whereNotNull('archived_at')
            ->withCount('records')
            ->orderBy('name')
            ->get();

        $requestedWorksheet = (int) $request->query('worksheet', 0);
        $worksheet = $worksheets->firstWhere('id', $requestedWorksheet) ?? $worksheets->first();

        $columns = collect();
        $records = null;
        $search = trim((string) $request->query('q', ''));
        $filters = array_filter(
            (array) $request->query('filters', []),
            static fn ($value) => is_scalar($value) && trim((string) $value) !== ''
        );

        if ($worksheet) {
            $columns = $worksheet->columns()->get();

            $recordsQuery = $worksheet->records()->with('cells');

            if ($search !== '') {
                $like = '%'.$search.'%';
                $recordsQuery->whereHas('cells', fn ($query) => $query->where('value', 'like', $like));
            }

            foreach ($filters as $columnId => $value) {
                $columnId = (int) $columnId;

                if (! $columns->contains('id', $columnId)) {
                    continue;
                }

                $like = '%'.trim((string) $value).'%';
                $recordsQuery->whereHas('cells', function ($query) use ($columnId, $like) {
                    $query->where('column_id', $columnId)->where('value', 'like', $like);
                });
            }

            $records = $recordsQuery
                ->orderBy('position')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString();
        }

        return view('programs.show', compact(
            'program',
            'worksheets',
            'archivedWorksheets',
            'worksheet',
            'columns',
            'records',
            'search',
            'filters'
        ));
    }

    public function edit(Program $program)
    {
        return view('programs.edit', compact('program'));
    }

    public function update(UpdateProgramRequest $request, Program $program)
    {
        $program->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ]);

        $this->log('Updated program.', 'Programs', 'Updated program "'.$program->name.'".');

        return redirect()
            ->route('programs.show', $program)
            ->with('success', 'Program details updated.');
    }

    public function archive(Program $program)
    {
        if (! $program->isArchived()) {
            $program->update(['archived_at' => now()]);
            DashboardCache::invalidate();
            $this->log('Archived program.', 'Programs', 'Archived program "'.$program->name.'". Its worksheets and records were kept.');
        }

        return redirect()
            ->route('programs.index')
            ->with('success', 'Program archived. Its worksheets and records were kept.');
    }

    public function restore(Program $program)
    {
        if ($program->isArchived()) {
            $program->update(['archived_at' => null]);
            DashboardCache::invalidate();
            $this->log('Restored archived program.', 'Programs', 'Restored archived program "'.$program->name.'".');
        }

        return redirect()
            ->route('programs.show', $program)
            ->with('success', 'Program restored.');
    }

    public function moveToTrash(Program $program)
    {
        if (! $program->isArchived()) {
            return redirect()
                ->route('programs.index')
                ->with('error', 'Only archived programs can be moved to Trash.');
        }

        if (Schema::hasColumn('programs', 'trashed_from_archived_at') && Schema::hasColumn('programs', 'deleted_by')) {
            $program->forceFill([
                'trashed_from_archived_at' => $program->archived_at,
                'deleted_by' => Auth::id(),
            ])->save();
        }

        $program->delete();
        DashboardCache::invalidate();

        $this->log('Moved program to Trash.', 'Programs', 'Moved program "'.$program->name.'" to Trash. Related worksheets, records, beneficiaries, and intervention references were preserved.');

        return redirect()
            ->route('programs.index', ['archived' => 1])
            ->with('success', 'Program moved to Trash. Related worksheets, records, beneficiaries, and intervention references were preserved.');
    }

    public function trash(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $programs = Program::onlyTrashed()
            ->with(['creator', 'deletedBy'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->withCount([
                'worksheets as worksheets_count',
                'records',
            ])
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('programs.trash', compact('programs', 'search'));
    }

    public function restoreFromTrash(int $program)
    {
        $program = Program::onlyTrashed()->findOrFail($program);
        $restoreArchivedAt = Schema::hasColumn('programs', 'trashed_from_archived_at')
            ? $program->trashed_from_archived_at
            : null;

        $program->restore();

        $updates = [];
        if (Schema::hasColumn('programs', 'archived_at')) {
            $updates['archived_at'] = $restoreArchivedAt ?? $program->archived_at ?? now();
        }
        if (Schema::hasColumn('programs', 'trashed_from_archived_at')) {
            $updates['trashed_from_archived_at'] = null;
        }
        if (Schema::hasColumn('programs', 'deleted_by')) {
            $updates['deleted_by'] = null;
        }
        if ($updates !== []) {
            $program->forceFill($updates)->save();
        }

        DashboardCache::invalidate();
        $this->log('Restored program from Trash.', 'Programs', 'Restored program "'.$program->name.'" from Trash to its previous state.');

        $target = $program->isArchived()
            ? route('programs.index', ['archived' => 1])
            : route('programs.show', $program);

        return redirect($target)
            ->with('success', 'Program restored from Trash.');
    }

    public function forceDelete(Request $request, int $program)
    {
        $request->validate([
            'confirm_name' => ['required', 'string'],
            'confirm_delete' => ['accepted'],
        ]);

        $program = Program::onlyTrashed()->withCount(['interventions', 'beneficiaries'])->findOrFail($program);

        if (trim((string) $request->input('confirm_name')) !== $program->name) {
            return redirect()
                ->route('programs.trash')
                ->with('error', 'Permanent deletion cancelled: the program name confirmation did not match.');
        }

        $blocking = $this->permanentDeleteBlockers($program);
        if ($blocking !== null) {
            return redirect()
                ->route('programs.trash')
                ->with('error', $blocking);
        }

        $name = $program->name;

        DB::transaction(function () use ($program) {
            if (Schema::hasTable('master_lists') && Schema::hasColumn('master_lists', 'program_id')) {
                DB::table('master_lists')->where('program_id', $program->id)->update(['program_id' => null, 'worksheet_id' => null]);
            }
            if (Schema::hasTable('interventions') && Schema::hasColumn('interventions', 'program_id')) {
                DB::table('interventions')->where('program_id', $program->id)->update(['program_id' => null, 'worksheet_id' => null]);
            }

            Worksheet::where('program_id', $program->id)->get()->each(function (Worksheet $worksheet) {
                $worksheet->forceDelete();
            });

            $program->forceDelete();
        });

        DashboardCache::invalidate();
        $this->log('Permanently deleted program.', 'Programs', 'Permanently deleted program "'.$name.'" and its worksheet data. Intervention and master list history references were detached where applicable.');

        return redirect()
            ->route('programs.trash')
            ->with('success', 'Program permanently deleted.');
    }

    private function permanentDeleteBlockers(Program $program): ?string
    {
        $checks = [];

        if (Schema::hasTable('interventions') && Schema::hasColumn('interventions', 'program_id')) {
            $count = DB::table('interventions')->where('program_id', $program->id)->count();
            if ($count > 0) {
                $checks[] = $count.' intervention record(s) reference this program; they will be detached (kept with program reference cleared) before deletion.';
            }
        }

        if (Schema::hasTable('master_lists') && Schema::hasColumn('master_lists', 'program_id')) {
            $count = DB::table('master_lists')->where('program_id', $program->id)->count();
            if ($count > 0) {
                $checks[] = $count.' master list record(s) reference this program; they will be detached before deletion.';
            }
        }

        // No hard blockers for this schema because FK constraints use nullOnDelete/cascade
        // and we explicitly detach/handle references in a transaction. The method is kept
        // so future dependencies can return a blocking message.
        return null;
    }

    private function log(string $action, string $module, string $description): void
    {
        try {
            if (class_exists(SystemLog::class)) {
                SystemLog::withoutGlobalScope('active')->create([
                    'user_id' => Auth::id(),
                    'action' => $action,
                    'module' => $module,
                    'description' => $description,
                    'ip_address' => request()->ip(),
                ]);
            }
        } catch (\Throwable $e) {
            // Audit logging must never block the action.
        }
    }
}
