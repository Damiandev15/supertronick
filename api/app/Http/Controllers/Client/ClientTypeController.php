<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client\ClientType;
use Illuminate\Http\Request;

class ClientTypeController extends Controller
{
    public function index()
    {
        return response()->json([
            'client_types' => ClientType::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:client_types,name',
            'description' => 'nullable|string|max:255',
            'state' => 'nullable|integer|in:0,1',
        ]);

        $type = ClientType::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'state' => $validated['state'] ?? 1,
        ]);

        return response()->json([
            'message' => 'Tipo de cliente creado.',
            'client_type' => $type,
        ], 201);
    }

    public function update(Request $request, int|string $id)
    {
        $type = ClientType::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:client_types,name,' . $type->id,
            'description' => 'nullable|string|max:255',
            'state' => 'nullable|integer|in:0,1',
        ]);

        $type->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'state' => $validated['state'] ?? $type->state,
        ]);

        return response()->json([
            'message' => 'Tipo de cliente actualizado.',
            'client_type' => $type,
        ]);
    }

    public function destroy(int|string $id)
    {
        $type = ClientType::findOrFail($id);
        if (in_array((int) $type->id, [1, 2], true)) {
            return response()->json([
                'message' => 'Los tipos base (Cliente Bolivares, Cliente Divisas y Cliente Cashea) no se pueden eliminar.',
            ], 422);
        }

        $type->delete();

        return response()->json([
            'message' => 'Tipo de cliente eliminado.',
        ]);
    }
}
