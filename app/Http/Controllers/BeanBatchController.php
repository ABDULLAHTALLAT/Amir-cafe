<?php

namespace App\Http\Controllers;

use App\Models\BeanBatch;
use App\Models\Ingredient;
use App\Services\BeanBatchService;
use Illuminate\Http\Request;

class BeanBatchController extends Controller
{
    public function index(BeanBatchService $batches)
    {
        $open = BeanBatch::with('ingredient')->whereNotNull('open_key')->orderBy('id')->get();

        return view('batches', [
            'open' => $open->map(fn (BeanBatch $b) => ['batch' => $b, 'progress' => $batches->progress($b)]),
            'closed' => BeanBatch::with('ingredient')->whereNotNull('closed_at')->latest('closed_at')->latest('id')->paginate(20),
            'beans' => Ingredient::where('kind', 'bean')->whereNotIn('id', $open->pluck('ingredient_id'))->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, BeanBatchService $batches)
    {
        $data = $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'weight' => 'required|numeric|min:0.05|max:100',
        ]);
        $bean = Ingredient::where('kind', 'bean')->findOrFail($data['ingredient_id']);
        $batches->open($bean, (int) round($data['weight'] * 1000), $request->user());

        return back()->with('ok', __('Bag opened'));
    }

    public function close(Request $request, BeanBatch $batch, BeanBatchService $batches)
    {
        $data = $request->validate(['leftover' => 'required|integer|min:0|max:100000']);
        $batches->close($batch, (int) $data['leftover'], $request->user());

        return back()->with('ok', __('Bag closed'));
    }
}
