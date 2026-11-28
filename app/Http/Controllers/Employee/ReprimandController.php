<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReprimandRequest;
use App\Models\Reprimand;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Teguran di PWA: kepala sekolah mengirim dan menarik, pegawai menandai dibaca.
 */
class ReprimandController extends Controller
{
    public function index(Request $request): View
    {
        return view('attendance.reprimands.index', [
            'reprimands' => Reprimand::with('user:id,name')
                ->where('sender_id', $request->user()->id)
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('attendance.reprimands.create', [
            'users' => User::query()->reprimandableBy($request->user())->orderBy('name')->get(['id', 'name']),
            'selected' => $request->integer('user'),
        ]);
    }

    public function store(StoreReprimandRequest $request): RedirectResponse
    {
        Reprimand::create([...$request->validated(), 'sender_id' => $request->user()->id]);

        return redirect()->route('attendance.reprimands.index')->with('success', 'Teguran terkirim.');
    }

    public function destroy(Reprimand $reprimand): RedirectResponse
    {
        Gate::authorize('delete', $reprimand);

        $reprimand->delete();

        return redirect()->route('attendance.reprimands.index')->with('success', 'Teguran ditarik.');
    }

    public function read(Reprimand $reprimand): RedirectResponse
    {
        Gate::authorize('acknowledge', $reprimand);

        if ($reprimand->read_at === null) {
            $reprimand->update(['read_at' => now()]);
        }

        return back();
    }
}
