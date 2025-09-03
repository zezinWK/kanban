<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Column;
use App\Models\Board;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function show($id)
    {
        $card = Card::with('column.board')->find($id);
        if (!$card) return response()->json(['error' => 'Card not found'], 404);

        return response()->json($card);
    }

    public function store(Request $request, $boardId)
    {
        $board = Board::find($boardId);
        if (!$board) return response()->json(['error' => 'Board not found'], 404);

        $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string',
            'column_id' => 'required|exists:columns,id'
        ]);

        $column = Column::find($request->column_id);

        if ($column->board_id != $board->id) {
            return response()->json(['error' => 'Column does not belong to board'], 400);
        }

        if ($column->cards()->count() >= $column->wip_limit) {
            return response()->json(['error' => 'WIP limit reached'], 422);
        }

        $card = Card::create([
            'board_id' => $board->id,
            'column_id' => $column->id,
            'title' => $request->title,
            'description' => $request->description,
            'position' => $column->cards()->count(),
            'created_by' => $request->user->id
        ]);

        return response()->json($card, 201);
    }

    public function update(Request $request, $id)
    {
        $card = Card::find($id);
        if (!$card) return response()->json(['error' => 'Card not found'], 404);

        $request->validate([
            'title' => 'sometimes|required|string|max:120',
            'description' => 'nullable|string',
            'column_id' => 'sometimes|required|exists:columns,id'
        ]);

        if ($request->column_id) {
            $newColumn = Column::find($request->column_id);

            if ($newColumn->board_id != $card->board_id) {
                return response()->json(['error' => 'Column does not belong to board'], 400);
            }

            if ($newColumn->cards()->count() >= $newColumn->wip_limit) {
                return response()->json(['error' => 'WIP limit reached'], 422);
            }

            $card->column_id = $newColumn->id;
            $card->position = $newColumn->cards()->count();
        }

        if ($request->title) $card->title = $request->title;
        if ($request->description) $card->description = $request->description;

        $card->save();

        return response()->json($card);
    }

    public function destroy(Request $request, $id)
    {
        $card = Card::find($id);
        if (!$card) return response()->json(['error' => 'Card not found'], 404);

        $card->delete();
        return response()->json(['message' => 'Card deleted']);
    }
}
