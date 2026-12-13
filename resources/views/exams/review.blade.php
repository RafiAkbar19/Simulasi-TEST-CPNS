@extends('layouts.app')

@section('title', 'Hasil & Pembahasan — ' . $attempt->modeLabel())

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    {{-- Top Score & Status Banner --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white">
                        Sesi #{{ $attempt->id }}
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                        {{ $attempt->modeLabel() }}
                    </span>
                    @if($attempt->is_passed === true)
                        <span class="rounded-lg bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 ring-1 ring-emerald-300">
                            LULUS PASSING GRADE SKD
                        </span>
                    @elseif($attempt->is_passed === false)
                        <span class="rounded-lg bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800 ring-1 ring-rose-300">
                            BELUM MEMENUHI PASSING GRADE SKD
                        </span>
                    @else
                        <span class="rounded-lg bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 ring-1 ring-blue-300">
                            UJIAN SELESAI &amp; TEREKAP
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                    Total Skor: {{ $attempt->total_score }}
                    <span class="text-base font-medium text-slate-500">/ {{ $summary['max_possible_score'] }}</span>
                </h1>
                <p class="text-sm text-slate-600">
                    Selesai pada {{ $attempt->finished_at?->timezone('Asia/Makassar')->format('d M Y, H:i:s') }} WITA ·
                    Terjawab {{ $summary['answered'] }}/{{ $summary['total_questions'] }} soal ·
                    Skor Maksimal/Benar {{ $summary['correct_or_max'] }} butir ·
                    Ragu-ragu {{ $summary['unsure'] }} butir
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('dashboard') }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    ← Kembali ke Beranda
                </a>
                <form action="{{ route('exams.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="exam_type" value="{{ $attempt->exam_type }}">
                    @if(str_starts_with($attempt->exam_type, 'LATIHAN_'))
                        <input type="hidden" name="question_count" value="{{ $summary['total_questions'] }}">
                    @endif
                    <button type="submit"
                            class="cursor-pointer rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                        Mulai Sesi Baru (Soal Prioritas Baru)
                    </button>
                </form>
            </div>
        </div>

        {{-- Subtest Breakdown Cards --}}
        @php
            $gridColsClass = match (count($categoryBreakdown)) {
                3 => 'lg:grid-cols-3',
                4 => 'lg:grid-cols-4',
                default => 'lg:grid-cols-2',
            };
        @endphp
        <div class="mt-6 grid gap-4 sm:grid-cols-2 {{ $gridColsClass }}">
            @foreach($categoryBreakdown as $cat => $data)
                @php
                    $pct = $data['max_score'] > 0 ? min(100, round(($data['earned_score'] / $data['max_score']) * 100)) : 0;
                    $catTitle = match ($cat) {
                        'TWK' => 'TWK (Wawasan Kebangsaan)',
                        'TIU' => 'TIU (Intelegensia Umum)',
                        'TKP' => 'TKP (Karakteristik Pribadi)',
                        'SKB_PLP' => 'SKB PLP Ahli Pertama',
                        default => $cat,
                    };
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-sm font-bold text-slate-900">{{ $catTitle }}</div>
                        @if($data['passed'] === true)
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">Memenuhi PG</span>
                        @elseif($data['passed'] === false)
                            <span class="rounded-md bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700">Di Bawah PG</span>
                        @else
                            <span class="rounded-md bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">{{ $pct }}%</span>
                        @endif
                    </div>

                    <div class="mt-2 flex items-baseline justify-between">
                        <div class="text-2xl font-extrabold text-slate-900">
                            {{ $data['earned_score'] }}
                            <span class="text-sm font-medium text-slate-500">/ {{ $data['max_score'] }}</span>
                        </div>
                        @if($data['passing_grade'] !== null)
                            <span class="text-xs font-semibold text-slate-600">
                                Ambang Batas: {{ $data['passing_grade'] }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full rounded-full {{ $data['passed'] === false ? 'bg-rose-500' : 'bg-emerald-600' }}"
                             style="width: {{ $pct }}%"></div>
                    </div>

                    <div class="mt-2 text-xs text-slate-500">
                        {{ $data['correct_or_max'] }} dari {{ $data['count'] }} butir meraih skor maksimal ·
                        {{ $data['answered'] }}/{{ $data['count'] }} dijawab
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Filter Toolbar --}}
    <section class="sticky top-16 z-20 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-sm backdrop-blur">
        <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
            {{-- Status Filters --}}
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-status-filter="all"
                        class="status-filter-btn cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition">
                    Semua Soal ({{ $summary['total_questions'] }})
                </button>
                <button type="button" data-status-filter="incorrect"
                        class="status-filter-btn cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition">
                    Salah / Skor Tidak Maksimal ({{ $summary['not_max_or_wrong'] }})
                </button>
                <button type="button" data-status-filter="unsure"
                        class="status-filter-btn cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition">
                    Ragu-ragu ({{ $summary['unsure'] }})
                </button>
            </div>

            {{-- Category Filters --}}
            @if($presentCategories->count() > 1)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Kategori:</span>
                    <button type="button" data-cat-filter="ALL"
                            class="cat-filter-btn cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition">
                        Semua
                    </button>
                    @foreach($presentCategories as $cat)
                        <button type="button" data-cat-filter="{{ $cat }}"
                                class="cat-filter-btn cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition">
                            {{ $cat === 'SKB_PLP' ? 'SKB PLP' : $cat }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="mt-2 text-xs text-slate-500">
            Menampilkan <strong id="visible-count">{{ $summary['total_questions'] }}</strong> butir soal.
        </div>
    </section>

    {{-- Question Review Cards --}}
    <section id="review-cards-container" class="space-y-6">
        @foreach($items as $item)
            @php
                $q = $item->question;
                $isTkp = $q->isTkp();
                $isMax = $item->isCorrectOrMax();
                $bestKey = $q->bestOptionKey();
                $selected = $item->selected_option;
            @endphp
            <article class="review-card rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7"
                     data-category="{{ $q->category }}"
                     data-incorrect="{{ $isMax ? '0' : '1' }}"
                     data-unsure="{{ $item->is_unsure ? '1' : '0' }}">
                {{-- Card Header --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white">
                            No. {{ $item->question_order }}
                        </span>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700">
                            {{ $q->code }}
                        </span>
                        <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">
                            {{ $q->category === 'SKB_PLP' ? 'SKB PLP' : $q->category }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">{{ $q->subtopic }}</span>
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-slate-600">
                            {{ $q->difficulty }}
                        </span>
                        @if($item->is_unsure)
                            <span class="rounded-md bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900 ring-1 ring-amber-300">
                                Ditandai Ragu-ragu
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if(!$item->isAnswered())
                            <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                Tidak Dijawab · 0 Poin
                            </span>
                        @elseif($isTkp)
                            <span class="rounded-lg px-3 py-1 text-xs font-bold {{ $item->earned_score === 5 ? 'bg-emerald-100 text-emerald-800' : ($item->earned_score >= 3 ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800') }}">
                                Skor TKP: {{ $item->earned_score }} / 5 Poin
                            </span>
                        @elseif($isMax)
                            <span class="rounded-lg bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                                Benar (+5 Poin)
                            </span>
                        @else
                            <span class="rounded-lg bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800">
                                Salah (0 Poin)
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Question Text --}}
                <div class="mt-4 whitespace-pre-line text-base leading-relaxed text-slate-900">{{ $q->question_text }}</div>

                {{-- Options A-E --}}
                <div class="mt-5 space-y-2.5">
                    @foreach(['A', 'B', 'C', 'D', 'E'] as $optKey)
                        @php
                            $optText = $q->options[$optKey] ?? '';
                            $isUserChoice = $selected === $optKey;
                            $isBest = $bestKey === $optKey;
                            $optScore = $isTkp ? ($q->option_scores[$optKey] ?? 0) : ($isBest ? 5 : 0);

                            $cardStyle = 'border-slate-200 bg-white text-slate-800';
                            if ($isBest) {
                                $cardStyle = 'border-emerald-500 bg-emerald-50/80 text-emerald-950 ring-1 ring-emerald-300';
                            } elseif ($isUserChoice && !$isBest) {
                                $cardStyle = $isTkp
                                    ? 'border-amber-400 bg-amber-50/80 text-amber-950'
                                    : 'border-rose-400 bg-rose-50/80 text-rose-950';
                            }
                        @endphp
                        <div class="flex items-start justify-between gap-3 rounded-xl border p-3.5 text-sm {{ $cardStyle }}">
                            <div class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-bold {{ $isBest ? 'bg-emerald-600 text-white' : ($isUserChoice ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $optKey }}
                                </span>
                                <span class="leading-relaxed">{{ $optText }}</span>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                @if($isUserChoice)
                                    <span class="rounded-md bg-slate-900 px-2 py-0.5 text-[11px] font-bold text-white">
                                        Pilihan Anda
                                    </span>
                                @endif
                                @if($isTkp)
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-bold {{ $optScore === 5 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                        Bobot {{ $optScore }}
                                    </span>
                                @elseif($isBest)
                                    <span class="rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                        Kunci Jawaban
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Rationale Box --}}
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-900">
                        Alasan Jawaban Benar &amp; Analisis Pengecoh
                    </div>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-800">
                        {{ $q->rationale }}
                    </p>
                </div>

                {{-- Solving Steps Box (Mandatory for TIU, shown whenever present) --}}
                @if(!empty($q->solving_steps))
                    <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50/70 p-4">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-indigo-900">
                            <span>Cara Menjawab Sistematis (Langkah Penyelesaian {{ $q->category }})</span>
                        </div>
                        <ol class="mt-2.5 space-y-2">
                            @foreach($q->solving_steps as $idx => $step)
                                <li class="flex items-start gap-2.5 text-sm text-slate-800">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-[11px] font-bold text-white">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="leading-relaxed">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </article>
        @endforeach
    </section>

    <div id="empty-filter-state" class="hidden rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
        Tidak ada soal yang cocok dengan kombinasi filter saat ini.
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let activeStatus = @json($initialFilter);
    let activeCategory = @json($initialCategory);

    const statusButtons = document.querySelectorAll('.status-filter-btn');
    const catButtons = document.querySelectorAll('.cat-filter-btn');
    const cards = document.querySelectorAll('.review-card');
    const visibleCountEl = document.getElementById('visible-count');
    const emptyStateEl = document.getElementById('empty-filter-state');

    function applyFilters() {
        statusButtons.forEach(btn => {
            const isActive = btn.dataset.statusFilter === activeStatus;
            btn.className = isActive
                ? 'status-filter-btn cursor-pointer rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white transition'
                : 'status-filter-btn cursor-pointer rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200 transition';
        });

        catButtons.forEach(btn => {
            const isActive = btn.dataset.catFilter === activeCategory;
            btn.className = isActive
                ? 'cat-filter-btn cursor-pointer rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-bold text-white transition'
                : 'cat-filter-btn cursor-pointer rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition';
        });

        let shown = 0;
        cards.forEach(card => {
            const matchCat = activeCategory === 'ALL' || card.dataset.category === activeCategory;
            let matchStatus = true;
            if (activeStatus === 'incorrect') {
                matchStatus = card.dataset.incorrect === '1';
            } else if (activeStatus === 'unsure') {
                matchStatus = card.dataset.unsure === '1';
            }

            if (matchCat && matchStatus) {
                card.classList.remove('hidden');
                shown++;
            } else {
                card.classList.add('hidden');
            }
        });

        visibleCountEl.textContent = shown;
        if (shown === 0) {
            emptyStateEl.classList.remove('hidden');
        } else {
            emptyStateEl.classList.add('hidden');
        }

        const url = new URL(window.location.href);
        url.searchParams.set('filter', activeStatus);
        url.searchParams.set('category', activeCategory);
        window.history.replaceState({}, '', url);
    }

    statusButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.statusFilter;
            applyFilters();
        });
    });

    catButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            activeCategory = btn.dataset.catFilter;
            applyFilters();
        });
    });

    applyFilters();
});
</script>
@endpush
