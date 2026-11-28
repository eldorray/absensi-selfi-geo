<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReprimandRequest;
use App\Models\Reprimand;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Teguran untuk pegawai, dikelola admin (semua kantor).
 */
class ReprimandController extends Controller
{
    public function index(): View
    {
        return view('admin.reprimands.index', [
            'reprimands' => Reprimand::with(['user:id,name,office_id', 'user.office:id,name', 'sender:id,name'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.reprimands.create', [
            'users' => User::query()->reprimandableBy($request->user())->with('office:id,name')->orderBy('name')->get(['id', 'name', 'office_id']),
            'selected' => $request->integer('user'),
        ]);
    }

    public function store(StoreReprimandRequest $request): RedirectResponse
    {
        Reprimand::create([...$request->validated(), 'sender_id' => $request->user()->id]);

        return redirect()->route('admin.reprimands.index')->with('status', 'Teguran terkirim.');
    }

    public function destroy(Reprimand $reprimand): RedirectResponse
    {
        Gate::authorize('delete', $reprimand);

        $reprimand->delete();

        return redirect()->route('admin.reprimands.index')->with('status', 'Teguran ditarik.');
    }
}
