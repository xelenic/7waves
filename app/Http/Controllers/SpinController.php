<?php

namespace App\Http\Controllers;

use App\Actions\SpinWheel;
use App\Http\Requests\StoreSpinRequest;
use App\Support\Campaign;
use App\Support\Wheel;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SpinController extends Controller
{
    public function show(): View
    {
        $slices = Wheel::slices();

        return view('wheel', [
            'slices' => $slices->select(['label', 'wins']),
            'isOpen' => Wheel::isOpen($slices),
            'isDrawOpen' => Campaign::isOpen(),
        ]);
    }

    public function store(StoreSpinRequest $request, SpinWheel $spinWheel): JsonResponse
    {
        $result = $spinWheel->handle($request->validated(), $request->reusableEntry());

        abort_if($result === null, 403, 'The prize wheel is closed.');

        return response()->json([
            'slices' => $result['slices']->select(['label', 'wins']),
            'landed' => $result['landed'],
            'bill_number' => $request->validated('bill_number'),
        ], 201);
    }
}
