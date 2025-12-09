<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rule;
use Illuminate\Support\Facades\Log;

class RulesController extends Controller
{
    public function index()
    {
        $rules = Rule::orderByDesc('points')->paginate(20);
        return view('rules.index', compact('rules'));
    }

    public function create()
    {
        return view('rules.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'points' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            Rule::create($validated);
            return redirect()->route('rules.index')->with('success','Rule berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('Rules store error: '.$e->getMessage());
            return back()->withErrors(['error'=>'Gagal membuat rule: '.$e->getMessage()])->withInput();
        }
    }

    public function edit(Rule $rule)
    {
        return view('rules.edit', compact('rule'));
    }

    public function update(Request $request, Rule $rule)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'points' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            $rule->update($validated);
            return redirect()->route('rules.index')->with('success','Rule diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Rules update error: '.$e->getMessage());
            return back()->withErrors(['error'=>'Gagal memperbarui rule: '.$e->getMessage()])->withInput();
        }
    }

    public function destroy(Rule $rule)
    {
        try {
            $rule->delete();
            return redirect()->route('rules.index')->with('success','Rule dihapus.');
        } catch (\Throwable $e) {
            Log::error('Rules destroy error: '.$e->getMessage());
            return back()->with('error','Gagal menghapus rule: '.$e->getMessage());
        }
    }
}
