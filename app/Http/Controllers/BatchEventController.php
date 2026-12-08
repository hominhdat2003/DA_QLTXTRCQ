<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchEvent;
use App\Services\BatchEventIntegrityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BatchEventController extends Controller
{
    public function store(Request $request, Batch $batch, BatchEventIntegrityService $integrity): RedirectResponse
    {
        $data = $request->validate([
            'event_type' => ['required', Rule::in(array_keys(BatchEvent::STAGES))],
            'event_at' => ['required', 'date', 'before_or_equal:now'],
            'location' => ['nullable', 'string', 'max:180'],
            'details' => ['required', 'string', 'max:2000'],
            'reference_code' => ['nullable', 'string', 'max:120'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $integrity->record(
            $batch,
            $request->user(),
            $data,
            $request->user()->isAdmin() ? $request->boolean('is_public', true) : true,
        );

        return back()->with('success', 'Đã thêm sự kiện vào nhật ký lô; sự kiện cũ không bị ghi đè.');
    }
}
