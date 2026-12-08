<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterLeadsRequest;
use App\Models\Entry;
use App\Support\LeadCsv;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadExportController extends Controller
{
    /**
     * Download the leads that match the filters on the Leads page.
     */
    public function __invoke(FilterLeadsRequest $request): StreamedResponse
    {
        $entries = Entry::query()->filter($request->validated())->latest()->orderByDesc('id')->get();

        return response()->streamDownload(function () use ($entries): void {
            $stream = fopen('php://output', 'w');
            LeadCsv::write($stream, $entries);
            fclose($stream);
        }, 'seven-waves-leads-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
