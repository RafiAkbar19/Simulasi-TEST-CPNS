@extends('layouts.app')

@section('title', 'Beranda Simulasi — CAT CPNS & SKB PLP')

@section('content')
<div class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Hero & In-Progress Banner --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl space-y-2">
                <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-200">
                    Database Lokal SQLite · Anti-Duplikasi Soal Otomatis
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Platform Latihan CAT CPNS &amp; SKB PLP Ahli Pertama
                </h1>
                <p class="text-sm leading-relaxed text-slate-600 sm:text-base">
                    Dirancang khusus untuk persiapan seleksi formasi <strong>Pranata Laboratorium Pendidikan (PLP) Ahli Pertama</strong> di lingkungan Kemendiktisaintek — Politeknik Negeri Samarinda. Setiap sesi baru otomatis memprioritaskan soal yang belum pernah dikerjakan.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:w-auto">
                @php
                    $catLabels = [
                        'TWK' => ['label' => 'TWK', 'color' => 'text-indigo-700 bg-indigo-50 border-indigo-200'],
                        'TIU' => ['label' => 'TIU', 'color' => 'text-blue-700 bg-blue-50 border-blue-200'],
                        'TKP' => ['label' => 'TKP', 'color' => 'text-emerald-700 bg-emerald-50 border-emerald-200'],
                        'SKB_PLP' => ['label' => 'SKB PLP', 'color' => 'text-amber-800 bg-amber-50 border-amber-200'],
                    ];
                @endphp
                @foreach($categoryStats as $cat => $stat)
                    <div class="rounded-xl border p-3.5 {{ $catLabels[$cat]['color'] }}">
                        <div class="text-xs font-semibold uppercase tracking-wide opacity-80">
                            {{ $catLabels[$cat]['label'] }}
                        </div>
                        <div class="mt-1 text-2xl font-bold">{{ $stat['total'] }}</div>
                        <div class="mt-0.5 text-xs opacity-85">
                            {{ $stat['unseen'] }} belum dicoba
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($activeAttempt)
            <div class="mt-6 flex flex-col justify-between gap-4 rounded-xl border border-amber-300 bg-amber-50 p-4 sm:flex-row sm:items-center">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-sm font-bold text-amber-900">
                        <span class="inline-block h-2.5 w-2.5 animate-pulse rounded-full bg-amber-500"></span>
                        Sesi Ujian Masih Berlangsung (#{{ $activeAttempt->id }})
                    </div>
                    <p class="text-sm text-amber-800">
                        {{ $activeAttempt->modeLabel() }} · {{ $activeAttempt->attempt_questions_count }} soal ·
                        Sisa waktu sekitar <strong>{{ gmdate('H:i:s', $activeAttempt->remainingSeconds()) }}</strong>
                    </p>
                </div>
                <a href="{{ route('exams.show', $activeAttempt) }}"
                   class="inline-flex items-center justify-center rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                    Lanjutkan Ujian Sekarang →
                </a>
            </div>
        @endif
    </section>

    {{-- Main Simulation Modes --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-900">Mode Simulasi Ujian Utama</h2>
            <span class="text-xs font-medium text-slate-500">Total bank soal aktif: {{ $totalQuestions }} butir</span>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Simulasi SKD --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">
                                SKD CAT BKN
                            </span>
                            <h3 class="mt-2 text-xl font-bold text-slate-900">Simulasi SKD Lengkap</h3>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-slate-900">110 Soal</div>
                            <div class="text-xs font-medium text-slate-500">Durasi 100 Menit</div>
                        </div>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-slate-600">
                        Komposisi resmi Seleksi Kompetensi Dasar CPNS dengan ambang batas (passing grade) per sub-tes serta pembahasan mendalam beserta langkah penyelesaian sistematis untuk soal TIU.
                    </p>

                    <div class="mt-5 grid grid-cols-3 gap-3 text-center">
                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                            <div class="text-xs font-semibold text-slate-500">TWK</div>
                            <div class="mt-0.5 text-base font-bold text-slate-900">30 Soal</div>
                            <div class="text-xs text-slate-500">PG ≥ 65</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                            <div class="text-xs font-semibold text-slate-500">TIU</div>
                            <div class="mt-0.5 text-base font-bold text-slate-900">35 Soal</div>
                            <div class="text-xs text-slate-500">PG ≥ 80</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                            <div class="text-xs font-semibold text-slate-500">TKP</div>
                            <div class="mt-0.5 text-base font-bold text-slate-900">45 Soal</div>
                            <div class="text-xs text-slate-500">PG ≥ 166</div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('exams.store') }}" method="POST" class="mt-6">
                    @csrf
                    <input type="hidden" name="exam_type" value="SKD">
                    <button type="submit"
                            class="w-full cursor-pointer rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">
                        Mulai Simulasi SKD (110 Soal / 100 Menit)
                    </button>
                </form>
            </div>

            {{-- Simulasi SKB PLP --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">
                                SKB TEKNIS FORMASI
                            </span>
                            <h3 class="mt-2 text-xl font-bold text-slate-900">Simulasi SKB PLP Ahli Pertama</h3>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-slate-900">100 Soal</div>
                            <div class="text-xs font-medium text-slate-500">Durasi 90 Menit</div>
                        </div>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-slate-600">
                        Menguji kompetensi teknis pengelolaan laboratorium komputer/TI di perguruan tinggi vokasi: PermenPANRB 7/2019, perencanaan, pengoperasian perangkat/jaringan/server, perawatan &amp; kalibrasi, K3L, BMN, serta tata kelola Kemendiktisaintek.
                    </p>

                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                            <div class="text-xs font-semibold text-slate-500">Sistem Skor</div>
                            <div class="mt-0.5 text-sm font-bold text-slate-900">Benar +5 · Salah 0</div>
                            <div class="text-xs text-slate-500">Skor Maksimal 500</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                            <div class="text-xs font-semibold text-slate-500">Fokus Formasi</div>
                            <div class="mt-0.5 text-sm font-bold text-slate-900">Lab TI &amp; Vokasi</div>
                            <div class="text-xs text-slate-500">Politeknik Negeri Samarinda</div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('exams.store') }}" method="POST" class="mt-6">
                    @csrf
                    <input type="hidden" name="exam_type" value="SKB">
                    <button type="submit"
                            class="w-full cursor-pointer rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                        Mulai Simulasi SKB PLP (100 Soal / 90 Menit)
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- Secondary Practice Mode --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Mode Latihan Fokus per Sub-Tes</h2>
                <p class="text-sm text-slate-600">
                    Cocok untuk latihan cepat harian dengan durasi proporsional (~54 detik/soal) dan tetap menerapkan anti-duplikasi soal.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $practiceModes = [
                    ['type' => 'LATIHAN_TWK', 'cat' => 'TWK', 'title' => 'Latihan TWK', 'counts' => [10, 15, 20, 30]],
                    ['type' => 'LATIHAN_TIU', 'cat' => 'TIU', 'title' => 'Latihan TIU', 'counts' => [10, 15, 20, 35]],
                    ['type' => 'LATIHAN_TKP', 'cat' => 'TKP', 'title' => 'Latihan TKP', 'counts' => [10, 15, 25, 45]],
                    ['type' => 'LATIHAN_SKB_PLP', 'cat' => 'SKB_PLP', 'title' => 'Latihan SKB PLP', 'counts' => [10, 20, 30, 50]],
                ];
            @endphp

            @foreach($practiceModes as $pm)
                @php $available = $categoryStats[$pm['cat']]['total'] ?? 0; @endphp
                <form action="{{ route('exams.store') }}" method="POST"
                      class="flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    @csrf
                    <input type="hidden" name="exam_type" value="{{ $pm['type'] }}">
                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-slate-900">{{ $pm['title'] }}</h3>
                            <span class="text-xs font-medium text-slate-500">{{ $available }} tersedia</span>
                        </div>
                        <label class="mt-3 block text-xs font-medium text-slate-600">
                            Jumlah Soal
                            <select name="question_count"
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none">
                                @foreach($pm['counts'] as $cnt)
                                    @if($cnt <= $available)
                                        <option value="{{ $cnt }}" @selected($cnt === 15 || ($cnt === 20 && $pm['cat'] === 'SKB_PLP'))>
                                            {{ $cnt }} Soal ({{ (int) round($cnt * 0.9) }} Menit)
                                        </option>
                                    @endif
                                @endforeach
                                @if($available > 0 && !in_array($available, $pm['counts'], true))
                                    <option value="{{ $available }}">Semua ({{ $available }} Soal)</option>
                                @endif
                            </select>
                        </label>
                    </div>
                    <button type="submit"
                            class="mt-4 w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 transition hover:border-slate-900 hover:bg-slate-900 hover:text-white">
                        Mulai Latihan
                    </button>
                </form>
            @endforeach
        </div>
    </section>

    {{-- Attempt History --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-lg font-bold text-slate-900">Riwayat Sesi Tryout</h2>
        </div>

        @if($recentAttempts->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-slate-500">
                Belum ada riwayat ujian. Pilih salah satu mode simulasi di atas untuk memulai tryout pertama Anda.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Sesi</th>
                            <th class="px-6 py-3">Mode Ujian</th>
                            <th class="px-6 py-3">Waktu Mulai</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Rincian Skor</th>
                            <th class="px-6 py-3">Total / Hasil</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($recentAttempts as $item)
                            <tr class="hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-900">
                                    #{{ $item->id }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-medium text-slate-900">{{ $item->modeLabel() }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $item->answered_count }}/{{ $item->attempt_questions_count }} soal terjawab
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">
                                    {{ $item->started_at?->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    @if($item->isSubmitted())
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                            Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                                            Berlangsung
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-xs text-slate-600">
                                    @if(!$item->isSubmitted())
                                        <span class="text-slate-400">Menunggu submit</span>
                                    @elseif($item->exam_type === 'SKD')
                                        TWK <strong>{{ $item->score_twk }}</strong> ·
                                        TIU <strong>{{ $item->score_tiu }}</strong> ·
                                        TKP <strong>{{ $item->score_tkp }}</strong>
                                    @elseif($item->exam_type === 'SKB' || $item->exam_type === 'LATIHAN_SKB_PLP')
                                        SKB PLP <strong>{{ $item->score_skb }}</strong>
                                    @else
                                        TWK {{ $item->score_twk }} / TIU {{ $item->score_tiu }} / TKP {{ $item->score_tkp }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    @if($item->isSubmitted())
                                        <div class="font-bold text-slate-900">{{ $item->total_score }}</div>
                                        @if($item->is_passed === true)
                                            <span class="text-xs font-semibold text-emerald-700">Lulus Passing Grade</span>
                                        @elseif($item->is_passed === false)
                                            <span class="text-xs font-semibold text-rose-600">Belum Memenuhi PG</span>
                                        @else
                                            <span class="text-xs text-slate-500">Evaluasi Skor</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                    @if($item->isSubmitted())
                                        <a href="{{ route('exams.review', $item) }}"
                                           class="inline-flex rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Review &amp; Pembahasan
                                        </a>
                                    @else
                                        <a href="{{ route('exams.show', $item) }}"
                                           class="inline-flex rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                                            Lanjutkan
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
