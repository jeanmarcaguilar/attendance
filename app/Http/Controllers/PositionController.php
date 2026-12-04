<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index()
    {
        $positions = Position::withCount('employees')->orderBy('title')->paginate(15);
        return view('admin.positions.index', compact('positions'));
    }

    public function create()
    {
        return view('admin.positions.form', ['position' => new Position]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150', 'unique:positions,title'],
            'code' => ['nullable', 'string', 'max:20', 'unique:positions,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);
        Position::create($data);
        AuditService::log('position.created', null, $data);
        return redirect()->route('admin.positions.index')->with('success', 'Position created.');
    }

    public function edit(Position $position)
    {
        return view('admin.positions.form', compact('position'));
    }

    public function update(Request $request, Position $position)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150', 'unique:positions,title,'.$position->id],
            'code' => ['nullable', 'string', 'max:20', 'unique:positions,code,'.$position->id],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);
        $position->update($data);
        AuditService::log('position.updated', $position);
        return redirect()->route('admin.positions.index')->with('success', 'Position updated.');
    }

    public function destroy(Position $position)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        if ($position->employees()->exists()) {
            return back()->withErrors(['title' => 'Cannot delete a position with assigned employees.']);
        }
        $position->delete();
        return redirect()->route('admin.positions.index')->with('success', 'Position deleted.');
    }
}
