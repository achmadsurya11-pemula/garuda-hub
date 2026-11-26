@extends('layouts.app')

@section('title', $project->judul)

@section('content')
<div class="card">
    <h1>
        {{ $project->judul }}
        <span class="badge {{ $project->status === 'terbuka' ? 'open' : 'closed' }}">{{ $project->status }}</span>
    </h1>
    <p class="muted">
        Kategori: {{ $project->kategori }} | Klien: {{ $project->client->nama }} |
        Budget: Rp {{ number_format($project->budget_min, 0, ',', '.') }} - Rp {{ number_format($project->budget_max, 0, ',', '.') }} |
        Batas lelang: {{ $project->batas_lelang->format('Y-m-d') }}
    </p>
    <p>{!! nl2br(e($project->deskripsi)) !!}</p>
</div>

<div class="card">
    <h2>Penawaran ({{ $project->bids->count() }})</h2>
    @if($project->bids->isEmpty())
        <p>Belum ada penawaran.</p>
    @else
        <table>
            <tr>
                <th>Developer</th>
                <th>Harga</th>
                <th>Durasi</th>
                <th>Proposal</th>
                <th></th>
            </tr>
            @foreach($project->bids as $b)
                <tr class="{{ $b->is_winner ? 'winner' : '' }}">
                    <td>
                        <strong>{{ $b->developer->nama }}</strong>
                        <span style="color: #d97706; font-weight: bold; margin-left: 6px;">
                            ★ {{ $b->developer->averageRating() }} / 5
                            <small style="color: #6b7280; font-weight: normal;">({{ $b->developer->ratingsReceived->count() }} ulasan)</small>
                        </span>
                        @if($b->is_winner)
                            <span class="badge win">Pemenang</span>
                        @endif
                    </td>
                    <td>Rp {{ number_format($b->harga, 0, ',', '.') }}</td>
                    <td>{{ $b->durasi }} hari</td>
                    <td>{!! nl2br(e($b->proposal)) !!}</td>
                    <td>
                        @if(Auth::check() && Auth::user()->role === 'klien' && Auth::id() === $project->client_id && $project->status === 'terbuka')
                            <form method="post" action="{{ route('bids.pick') }}" onsubmit="return confirm('Pilih penawaran ini sebagai pemenang?')">
                                @csrf
                                <input type="hidden" name="project_id" value="{{ $project->id }}">
                                <input type="hidden" name="bid_id" value="{{ $b->id }}">
                                <button class="sm" type="submit">Pilih pemenang</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

@if(Auth::check() && Auth::user()->role === 'developer')
    @if($project->isOpen())
        <div class="card">
            <h2>Ajukan Penawaran</h2>
            <form method="post" action="{{ route('bids.store') }}">
                @csrf
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <div class="row">
                    <div>
                        <label>Harga (Rp)</label>
                        <input type="number" name="harga" min="1" required>
                    </div>
                    <div>
                        <label>Durasi (hari)</label>
                        <input type="number" name="durasi" min="1" required>
                    </div>
                </div>
                <label>Proposal</label>
                <textarea name="proposal" required></textarea>
                <p><button type="submit">Kirim penawaran</button></p>
            </form>
        </div>
    @else
        <div class="card"><p class="muted">Lelang sudah ditutup; penawaran tidak dapat diajukan.</p></div>
    @endif
@elseif(!Auth::check() && $project->isOpen())
    <div class="card"><p><a href="{{ route('login') }}">Masuk</a> sebagai developer untuk mengajukan penawaran.</p></div>
@endif

@php
    $winningBid = $project->bids->where('is_winner', true)->first();
@endphp

@if($project->status === 'ditutup' && $winningBid)
    <div class="card">
        <h3>Penilaian Developer ({{ $winningBid->developer->nama }})</h3>

        @if($project->rating)
            <div style="background: #fefce8; border: 1px solid #fef08a; padding: 14px; border-radius: 6px;">
                <div style="font-size: 16px; font-weight: bold; color: #b45309;">
                    Skor: {{ str_repeat('★', $project->rating->score) }}{{ str_repeat('☆', 5 - $project->rating->score) }} ({{ $project->rating->score }}/5)
                </div>
                @if($project->rating->review)
                    <p style="margin: 8px 0 0; color: #374151;">"{{ $project->rating->review }}"</p>
                @endif
            </div>
        @elseif(auth()->check() && auth()->id() === $project->client_id)
            <form action="{{ route('ratings.store', $project) }}" method="POST">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label for="score" style="display: block; font-weight: bold; margin-bottom: 4px;">Beri Skor Bintang (1 - 5):</label>
                    <select name="score" id="score" required style="padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; width: 220px;">
                        <option value="5">★★★★★ (5 - Sangat Memuaskan)</option>
                        <option value="4">★★★★☆ (4 - Memuaskan)</option>
                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                        <option value="1">★☆☆☆☆ (1 - Sangat Kurang)</option>
                    </select>
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="review" style="display: block; font-weight: bold; margin-bottom: 4px;">Ulasan Kinerja (Opsional):</label>
                    <textarea name="review" id="review" rows="3" placeholder="Tulis pengalaman bekerja sama dengan developer ini..." style="width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px;"></textarea>
                </div>

                <button type="submit">Kirim Penilaian</button>
            </form>
        @else
            <p class="muted" style="margin: 0;">Klien belum memberikan penilaian untuk proyek ini.</p>
        @endif
    </div>
@endif
@endsection
