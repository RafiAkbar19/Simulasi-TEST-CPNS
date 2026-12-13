@extends('layouts.app')

@section('title', 'Bank Soal & Impor Batch JSON — CAT CPNS & SKB PLP')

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

    <div class="grid gap-8 lg:grid-cols-12">
        {{-- Batch Import Form --}}
        <section class="space-y-6 lg:col-span-7">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h1 class="text-xl font-bold text-slate-900">Impor Batch Soal Baru (JSON)</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Perluas bank soal SQLite kapan saja menggunakan mekanisme <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">updateOrCreate</code> berbasis kode unik <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">code</code> tanpa menghapus riwayat tryout.
                </p>

                <form action="{{ route('questions.import.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <label class="block text-sm font-semibold text-slate-800">
                            Unggah File JSON (.json)
                        </label>
                        <input type="file" name="json_file" accept=".json,application/json,text/plain"
                               class="mt-2 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    </div>

                    <div class="relative flex items-center py-1">
                        <div class="grow border-t border-slate-200"></div>
                        <span class="mx-3 shrink text-xs font-medium uppercase text-slate-400">atau tempel JSON langsung</span>
                        <div class="grow border-t border-slate-200"></div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800">
                            Tempel Array JSON Soal
                        </label>
                        <textarea name="json_payload" rows="10"
                                  placeholder='[{"code": "TIU-041", "exam_type": "SKD", "category": "TIU", ...}]'
                                  class="mt-2 w-full rounded-xl border border-slate-300 p-3 font-mono text-xs text-slate-800 focus:border-blue-600 focus:outline-none">{{ old('json_payload') }}</textarea>
                    </div>

                    <button type="submit"
                            class="cursor-pointer rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                        Validasi &amp; Impor ke SQLite
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900">Impor via Artisan CLI</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Anda juga dapat mengimpor file JSON langsung dari terminal melalui perintah:
                </p>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-900 p-3.5 font-mono text-xs text-emerald-300">php artisan questions:import database/data/batch_baru.json</pre>

                <h3 class="mt-5 text-sm font-bold text-slate-900">Contoh Struktur JSON Soal</h3>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-slate-100 p-3.5 font-mono text-xs text-slate-800">[
  {
    "code": "TIU-041",
    "exam_type": "SKD",
    "category": "TIU",
    "subtopic": "Kemampuan Numerik - Deret Angka",
    "difficulty": "medium",
    "question_text": "Lanjutkan deret: 3, 6, 12, 24, ...",
    "options": { "A": "36", "B": "42", "C": "48", "D": "50", "E": "60" },
    "answer_key": "C",
    "option_scores": null,
    "rationale": "Setiap suku dikalikan 2 dari suku sebelumnya.",
    "solving_steps": [
      "Hitung rasio antarsuku: 6/3=2, 12/6=2, 24/12=2.",
      "Kalikan suku terakhir dengan 2: 24 × 2 = 48."
    ]
  }
]</pre>
            </div>
        </section>

        {{-- Current Question Bank Summary --}}
        <section class="lg:col-span-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">Distribusi Bank Soal</h2>
                    <span class="rounded-lg bg-slate-900 px-3 py-1 text-xs font-bold text-white">
                        Total {{ $totalQuestions }} Soal
                    </span>
                </div>

                <div class="mt-5 space-y-5">
                    @foreach(['TWK', 'TIU', 'TKP', 'SKB_PLP'] as $cat)
                        <div>
                            <div class="flex items-center justify-between text-sm font-bold text-slate-900">
                                <span>{{ $cat === 'SKB_PLP' ? 'SKB PLP Ahli Pertama' : $cat }}</span>
                                <span class="text-blue-700">{{ $categoryTotals[$cat] ?? 0 }} butir</span>
                            </div>
                            <ul class="mt-2 space-y-1.5 border-l-2 border-slate-200 pl-3 text-xs text-slate-600">
                                @foreach($subtopicBreakdown->get($cat, collect()) as $row)
                                    <li class="flex items-center justify-between gap-2">
                                        <span>{{ $row->subtopic }}</span>
                                        <span class="font-semibold text-slate-800">{{ $row->total }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
