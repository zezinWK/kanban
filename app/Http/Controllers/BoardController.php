<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Column;
use Illuminate\Http\Request;

class BoardController extends Controller
{
    public function index()
    {
        $boards = Board::select('id', 'title', 'description')->get();
        return response()->json($boards);
    }

    public function show($id)
    {
        $board = Board::with(['columns.cards'])->find($id);
        if (!$board) {
            return response()->json(['error' => 'Board not found'], 404);
        }
        return response()->json($board);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:80',
            'description' => 'nullable|string'
        ]);

        $user = $request->user;

        $board = Board::create([
            'title' => $request->title,
            'description' => $request->description,
            'owner_id' => $user->id
        ]);

        // Colunas padrão
        foreach (['To Do', 'Doing', 'Done'] as $name) {
            Column::create([
                'board_id' => $board->id,
                'name' => $name,
                'order' => 0,
                'wip_limit' => 999
            ]);
        }

        return response()->json($board, 201);
    }

    public function update(Request $request, $id)
    {
        $board = Board::find($id);
        if (!$board) return response()->json(['error' => 'Board not found'], 404);

        if ($request->user->id !== $board->owner_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $request->validate([
            'title' => 'sometimes|required|string|max:80',
            'description' => 'nullable|string'
        ]);

        $board->update($request->only(['title', 'description']));

        return response()->json($board);
    }

    public function destroy(Request $request, $id)
    {
        $board = Board::find($id);
        if (!$board) return response()->json(['error' => 'Board not found'], 404);

        if ($request->user->id !== $board->owner_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $board->delete();
        return response()->json(['message' => 'Board deleted']);
    }
}
