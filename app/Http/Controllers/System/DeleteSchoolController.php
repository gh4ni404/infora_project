<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\System\DeleteSchoolRequest;
use App\Models\School;
use App\Services\SchoolDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DeleteSchoolController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Administrator yang dapat menghapus data sekolah.');

        [$school] = $this->resolveSchoolContext($request);

        return view('system.delete-schools.index', compact('school'));
    }

    public function destroy(DeleteSchoolRequest $request, School $school, SchoolDeletionService $deletion): RedirectResponse
    {
        $this->authorizeSchool($request, $school);

        $schoolName = $school->name;
        $deletesCurrentUser = (int) $request->user()->school_id === $school->id;
        $deletion->delete($school);

        if ($deletesCurrentUser) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route($deletesCurrentUser ? 'login' : 'system.delete-schools.index')
            ->with('success', "Data sekolah {$schoolName} beserta seluruh data terkait berhasil dihapus secara permanen.");
    }
}
