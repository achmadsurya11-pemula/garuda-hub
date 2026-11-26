<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RatingController extends Controller
{
    public function store(Request $request, Project $project)
    {
        // Pastikan yang menilai adalah klien pemilik proyek
        if ($project->client_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses untuk menilai proyek ini.');
        }

        // Pastikan proyek sudah selesai/ditutup
        if ($project->status !== 'ditutup') {
            return back()->with('err', 'Rating hanya dapat diberikan pada proyek yang sudah ditutup.');
        }

        // Cari penawaran pemenang
        $winningBid = $project->bids()->where('is_winner', true)->first();
        if (!$winningBid) {
            return back()->with('err', 'Proyek ini tidak memiliki developer pemenang.');
        }

        // Cegah penilaian ganda
        if ($project->rating()->exists()) {
            return back()->with('err', 'Anda sudah memberikan rating untuk proyek ini.');
        }

        $validated = $request->validate([
            'score'  => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        Rating::create([
            'project_id'   => $project->id,
            'client_id'    => Auth::id(),
            'developer_id' => $winningBid->developer_id,
            'score'        => $validated['score'],
            'review'       => $validated['review'] ?? null,
        ]);

        return back()->with('ok', 'Terima kasih! Rating untuk developer berhasil disimpan.');
    }
}
