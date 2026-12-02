<?php

namespace App\Http\Controllers;

use App\Models\Worksheet;
use App\Support\WorksheetExcel;
use Illuminate\Support\Str;

class WorksheetDataController extends Controller
{
    public function export(Worksheet $worksheet, WorksheetExcel $excel)
    {
        $filename = Str::slug($worksheet->name) ?: 'worksheet';
        $filename .= '-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(
            function () use ($excel, $worksheet) {
                echo $excel->export($worksheet);
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }
}
