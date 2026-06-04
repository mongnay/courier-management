<?php

namespace App\Http\Controllers;

use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourierController extends Controller
{
 
    public function index(Request $request): JsonResponse
    {
        $query = Courier::query();

        // ── Search ───────────────────────────────────────────────
        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        // ── Level filter ─────────────────────────────────────────
        if ($request->filled('level')) {
            $levels = array_map('intval', explode(',', $request->input('level')));
            $query->ofLevels($levels);
        }

        // ── Sorting ──────────────────────────────────────────────
        if ($request->input('sort') === 'date') {
            $query->orderByDesc('created_at');
        } else {
            $query->orderBy('name');          // default
        }

        // ── Pagination ───────────────────────────────────────────
        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100)); // clamp 1–100

        $couriers = $query->paginate($perPage)->withQueryString();

        return response()->json($couriers);
    }

    // ── SHOW ─────────────────────────────────────────────────────

    /**
     * GET /api/couriers/{id}
     */
    public function show(Courier $courier): JsonResponse
    {
        return response()->json([
            'data' => $courier,
        ]);
    }

    // ── STORE ────────────────────────────────────────────────────

    /**
     * POST /api/couriers
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:couriers,email'],
            'phone'         => ['required', 'string', 'max:20'],
            'nik'           => ['required', 'string', 'size:16', 'unique:couriers,nik'],
            'level'         => ['required', 'integer', 'between:1,5'],
            'vehicle_type'  => ['required', 'in:motor,mobil,sepeda'],
            'vehicle_plate' => ['required', 'string', 'max:15'],
            'status'        => ['sometimes', 'in:active,inactive,suspended'],
            'joined_at'     => ['required', 'date'],
        ]);

        $courier = Courier::create($validated);

        return response()->json([
            'message' => 'Courier created successfully.',
            'data'    => $courier,
        ], 201);
    }

    // ── UPDATE ───────────────────────────────────────────────────

    /**
     * PUT/PATCH /api/couriers/{id}
     */
    public function update(Request $request, Courier $courier): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'email'         => ['sometimes', 'email', "unique:couriers,email,{$courier->id}"],
            'phone'         => ['sometimes', 'string', 'max:20'],
            'nik'           => ['sometimes', 'string', 'size:16', "unique:couriers,nik,{$courier->id}"],
            'level'         => ['sometimes', 'integer', 'between:1,5'],
            'vehicle_type'  => ['sometimes', 'in:motor,mobil,sepeda'],
            'vehicle_plate' => ['sometimes', 'string', 'max:15'],
            'status'        => ['sometimes', 'in:active,inactive,suspended'],
            'joined_at'     => ['sometimes', 'date'],
        ]);

        $courier->update($validated);

        return response()->json([
            'message' => 'Courier updated successfully.',
            'data'    => $courier->fresh(),
        ]);
    }

    // ── DESTROY ──────────────────────────────────────────────────

    /**
     * DELETE /api/couriers/{id}
     * Uses soft-delete so the record is recoverable.
     */
    public function destroy(Courier $courier): JsonResponse
    {
        $courier->delete();

        return response()->json([
            'message' => 'Courier deleted successfully.',
        ]);
    }
}
