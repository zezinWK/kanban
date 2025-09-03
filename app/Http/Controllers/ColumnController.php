<?php

namespace App\Http\Controllers;

use App\Models\Column;
use App\Models\Board;
use Illuminate\Http\Request;

class ColumnController extends Controller
{
    public function store(Request $request, $boardId)
    {
        $board = Board::find($boardId);
        if (!$board) return response()->json(['error' => 'Board not found'], 404);

        if ($request->user->id !== $board->owner_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:40',
            'wip_limit' => 'required|integer|min:0'
        ]);

        $column = Column::create([
            'board_id' => $board->id,
            'name' => $request->name,
            'order' => Column::where('board_id', $board->id)->count(),
            'wip_limit' => $request->wip_limit
        ]);

        return response()->json($column, 201);
    }

    public function update(Request $request, $id)
    {
        $column = Column::find($id);
        if (!$column) return response()->json(['error' => 'Column not found'], 404);

        if ($request->user->id !== $column->board->owner_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:40',
            'wip_limit' => 'sometimes|required|integer|min:0'
        ]);

        $column->update($request->only(['name', 'wip_limit']));

        return response()->json($column);
    }

    public function destroy(Request $request, $id)
    {
        $column = Column::find($id);
        if (!$column) return response()->json(['error' => 'Column not found'], 404);

        if ($request->user->id !== $column->board->owner_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $column->delete();
        return response()->json(['message' => 'Column deleted']);
    }
}
