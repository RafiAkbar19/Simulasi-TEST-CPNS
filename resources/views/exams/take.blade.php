@extends('layouts.app')

@section('title', 'Ujian Berlangsung — ' . $attempt->modeLabel())
@section('hide_navbar', '1')

@section('content')
<div id="cat-exam-app" class="min-h-screen bg-slate-100 pb-12">
    {{-- Distraction-Free CAT Header --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white shadow-xs">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-xs font-bold text-white">
                    CAT
                </div>
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ $attempt->modeLabel() }}</div>
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span>Sesi #{{ $attempt->id }}</span>
                        <span>·</span>
                        <span id="save-status" class="font-medium text-emerald-700">Tersimpan di SQLite</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:gap-4">
                <div class="hidden text-right text-xs text-slate-600 sm:block">
                    <div>Terjawab: <strong id="header-answered-count" class="text-slate-900">0</strong> / {{ $questionsPayload->count() }}</div>
                    <div>Ragu-ragu: <strong id="header-unsure-count" class="text-amber-700">0</strong></div>
                </div>

                <div id="timer-box"
                     class="flex items-center gap-2 rounded-xl border border-slate-300 bg-slate-900 px-3.5 py-2 text-white shadow-xs">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-300">Sisa Waktu</span>
                    <span id="countdown-display" class="font-mono text-base font-bold tracking-wider sm:text-lg">--:--:--</span>
                </div>

                <button type="button" id="open-submit-modal-top"
                        class="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 sm:text-sm">
                    Selesaikan Ujian
                </button>
            </div>
        </div>
    </header>

    {{-- Main CAT Workspace --}}
    <div class="mx-auto mt-6 grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
        {{-- Question Panel --}}
        <section class="lg:col-span-8">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                {{-- Question Meta Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="q-number-badge" class="rounded-lg bg-slate-900 px-3 py-1 text-sm font-bold text-white">
                            Soal No. 1
                        </span>
                        <span id="q-category-badge" class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 ring-1 ring-blue-200">
                            -
                        </span>
                        <span id="q-subtopic-badge" class="text-xs font-medium text-slate-500">
                            -
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span id="q-difficulty-badge" class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold uppercase text-slate-600">
                            -
                        </span>
                        <span id="q-state-badge" class="rounded-md px-2.5 py-0.5 text-xs font-semibold">
                            Belum Dijawab
                        </span>
                    </div>
                </div>

                {{-- Question Body --}}
                <div class="space-y-6 p-6 sm:p-8">
                    <div id="q-text" class="whitespace-pre-line text-base leading-relaxed text-slate-900"></div>

                    {{-- Options A-E --}}
                    <div id="options-container" class="space-y-3"></div>

                    <div class="flex items-center justify-between pt-1">
                        <button type="button" id="clear-option-btn"
                                class="cursor-pointer text-xs font-medium text-slate-500 underline-offset-2 hover:text-slate-800 hover:underline disabled:opacity-40">
                            Kosongkan pilihan jawaban
                        </button>
                        <span class="hidden text-xs text-slate-400 sm:inline">
                            Pintasan: tombol <kbd class="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px]">A</kbd>–<kbd class="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px]">E</kbd> pilih opsi, <kbd class="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px]">←</kbd>/<kbd class="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px]">→</kbd> pindah soal
                        </span>
                    </div>
                </div>

                {{-- Navigation Footer --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-6 py-4 rounded-b-2xl">
                    <button type="button" id="prev-btn"
                            class="cursor-pointer rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40">
                        ← Sebelumnya
                    </button>

                    <button type="button" id="unsure-btn"
                            class="cursor-pointer rounded-xl border border-amber-400 bg-amber-100 px-4 py-2.5 text-sm font-semibold text-amber-900 transition hover:bg-amber-200">
                        Simpan &amp; Ragu-ragu
                    </button>

                    <button type="button" id="next-btn"
                            class="cursor-pointer rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-40">
                        Berikutnya →
                    </button>
                </div>
            </div>
        </section>

        {{-- Side Question Navigation Matrix --}}
        <aside class="lg:col-span-4">
            <div class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 class="text-sm font-bold text-slate-900">Navigasi Nomor Soal</h2>
                    <span class="text-xs font-medium text-slate-500">{{ $questionsPayload->count() }} Butir</span>
                </div>

                {{-- Status Summary Counters --}}
                <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-lg bg-emerald-50 p-2 text-emerald-800 ring-1 ring-emerald-200">
                        <div id="stat-answered" class="text-base font-bold">0</div>
                        <div>Dijawab</div>
                    </div>
                    <div class="rounded-lg bg-amber-50 p-2 text-amber-900 ring-1 ring-amber-200">
                        <div id="stat-unsure" class="text-base font-bold">0</div>
                        <div>Ragu-ragu</div>
                    </div>
                    <div class="rounded-lg bg-slate-100 p-2 text-slate-700 ring-1 ring-slate-200">
                        <div id="stat-unanswered" class="text-base font-bold">0</div>
                        <div>Belum</div>
                    </div>
                </div>

                {{-- Legend --}}
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-emerald-600"></span> Sudah Dijawab
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-amber-400"></span> Ragu-ragu
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded border border-slate-300 bg-white"></span> Belum Dijawab
                    </span>
                </div>

                {{-- Number Grid --}}
                <div id="question-matrix"
                     class="mt-4 grid max-h-[420px] grid-cols-5 gap-2 overflow-y-auto p-1 sm:grid-cols-6 lg:grid-cols-5">
                </div>

                <div class="mt-5 border-t border-slate-200 pt-4">
                    <button type="button" id="open-submit-modal-side"
                            class="w-full cursor-pointer rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-700">
                        Selesaikan &amp; Kumpulkan Ujian
                    </button>
                </div>
            </div>
        </aside>
    </div>

    {{-- Confirmation Modal --}}
    <div id="submit-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Selesaikan Ujian</h3>
            <p class="mt-1 text-sm text-slate-600">
                Setelah dikumpulkan, jawaban dikunci dan sistem langsung menghitung skor serta menampilkan pembahasan lengkap.
            </p>

            <div class="mt-5 grid grid-cols-3 gap-3 text-center">
                <div class="rounded-xl bg-emerald-50 p-3 ring-1 ring-emerald-200">
                    <div id="modal-answered" class="text-xl font-bold text-emerald-700">0</div>
                    <div class="text-xs font-medium text-emerald-800">Terjawab</div>
                </div>
                <div class="rounded-xl bg-slate-100 p-3 ring-1 ring-slate-200">
                    <div id="modal-unanswered" class="text-xl font-bold text-slate-700">0</div>
                    <div class="text-xs font-medium text-slate-600">Belum Dijawab</div>
                </div>
                <div class="rounded-xl bg-amber-50 p-3 ring-1 ring-amber-200">
                    <div id="modal-unsure" class="text-xl font-bold text-amber-700">0</div>
                    <div class="text-xs font-medium text-amber-800">Ragu-ragu</div>
                </div>
            </div>

            <div id="modal-warning" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                Masih ada soal yang belum dijawab atau ditandai ragu-ragu. Pastikan Anda sudah memeriksa ringkasan di atas sebelum mengakhiri ujian.
            </div>

            <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" id="cancel-submit-btn"
                        class="cursor-pointer rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Kembali Mengerjakan
                </button>
                <form id="final-submit-form" action="{{ route('exams.submit', $attempt) }}" method="POST">
                    @csrf
                    <button type="submit" id="confirm-submit-btn"
                            class="cursor-pointer rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">
                        Ya, Selesaikan Ujian
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Auto-Submit Overlay --}}
    <div id="timeout-overlay" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/75 p-4 backdrop-blur-xs">
        <div class="max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">
            <div class="text-lg font-bold text-rose-700">Waktu Ujian Habis</div>
            <p class="mt-2 text-sm text-slate-600">
                Sistem mengunci jawaban Anda secara otomatis dan sedang memproses skor akhir...
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const questions = @json($questionsPayload);
    const saveUrl = @json(route('exams.answer', $attempt));
    const submitUrl = @json(route('exams.submit', $attempt));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    let currentIndex = 0;
    const firstUnanswered = questions.findIndex(q => !q.selected_option);
    if (firstUnanswered >= 0) {
        currentIndex = firstUnanswered;
    }

    let isSubmitting = false;
    let remainingSeconds = {{ (int) $remainingSeconds }};
    const deadlineMs = Date.now() + (remainingSeconds * 1000);

    const el = {
        countdown: document.getElementById('countdown-display'),
        timerBox: document.getElementById('timer-box'),
        saveStatus: document.getElementById('save-status'),
        headerAnswered: document.getElementById('header-answered-count'),
        headerUnsure: document.getElementById('header-unsure-count'),
        qNumberBadge: document.getElementById('q-number-badge'),
        qCategoryBadge: document.getElementById('q-category-badge'),
        qSubtopicBadge: document.getElementById('q-subtopic-badge'),
        qDifficultyBadge: document.getElementById('q-difficulty-badge'),
        qStateBadge: document.getElementById('q-state-badge'),
        qText: document.getElementById('q-text'),
        optionsContainer: document.getElementById('options-container'),
        clearOptionBtn: document.getElementById('clear-option-btn'),
        prevBtn: document.getElementById('prev-btn'),
        nextBtn: document.getElementById('next-btn'),
        unsureBtn: document.getElementById('unsure-btn'),
        matrix: document.getElementById('question-matrix'),
        statAnswered: document.getElementById('stat-answered'),
        statUnsure: document.getElementById('stat-unsure'),
        statUnanswered: document.getElementById('stat-unanswered'),
        submitModal: document.getElementById('submit-modal'),
        modalAnswered: document.getElementById('modal-answered'),
        modalUnanswered: document.getElementById('modal-unanswered'),
        modalUnsure: document.getElementById('modal-unsure'),
        modalWarning: document.getElementById('modal-warning'),
        timeoutOverlay: document.getElementById('timeout-overlay'),
        finalSubmitForm: document.getElementById('final-submit-form'),
    };

    function formatTime(totalSec) {
        const s = Math.max(0, Math.floor(totalSec));
        const hrs = Math.floor(s / 3600);
        const mins = Math.floor((s % 3600) / 60);
        const secs = s % 60;
        return [hrs, mins, secs].map(v => String(v).padStart(2, '0')).join(':');
    }

    function updateTimer() {
        if (isSubmitting) return;
        const secLeft = Math.max(0, Math.ceil((deadlineMs - Date.now()) / 1000));
        el.countdown.textContent = formatTime(secLeft);

        el.timerBox.classList.remove('bg-slate-900', 'bg-amber-600', 'bg-rose-700', 'animate-pulse');
        if (secLeft <= 180) {
            el.timerBox.classList.add('bg-rose-700', 'animate-pulse');
        } else if (secLeft <= 600) {
            el.timerBox.classList.add('bg-amber-600');
        } else {
            el.timerBox.classList.add('bg-slate-900');
        }

        if (secLeft <= 0) {
            autoSubmitOnTimeout();
        }
    }

    async function autoSubmitOnTimeout() {
        if (isSubmitting) return;
        isSubmitting = true;
        el.timeoutOverlay.classList.remove('hidden');
        el.timeoutOverlay.classList.add('flex');

        try {
            const resp = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });
            const data = await resp.json();
            window.location.href = data.redirect_url || (submitUrl.replace(/\/submit$/, '/review'));
        } catch (err) {
            el.finalSubmitForm.submit();
        }
    }

    function computeStats() {
        let answered = 0;
        let unsure = 0;
        let unanswered = 0;
        for (const q of questions) {
            if (q.is_unsure) {
                unsure++;
            }
            if (q.selected_option) {
                answered++;
            } else {
                unanswered++;
            }
        }
        return { answered, unsure, unanswered };
    }

    function renderStatsAndMatrix() {
        const stats = computeStats();
        el.headerAnswered.textContent = stats.answered;
        el.headerUnsure.textContent = stats.unsure;
        el.statAnswered.textContent = stats.answered;
        el.statUnsure.textContent = stats.unsure;
        el.statUnanswered.textContent = stats.unanswered;

        el.matrix.innerHTML = '';
        questions.forEach((q, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = q.order;

            let colorClasses = 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100';
            if (q.is_unsure) {
                colorClasses = 'border-amber-500 bg-amber-400 text-slate-950 hover:bg-amber-300';
            } else if (q.selected_option) {
                colorClasses = 'border-emerald-700 bg-emerald-600 text-white hover:bg-emerald-700';
            }

            const activeClasses = idx === currentIndex ? 'ring-2 ring-blue-600 ring-offset-2 font-extrabold' : 'font-semibold';
            btn.className = `cursor-pointer rounded-lg border py-2 text-xs transition ${colorClasses} ${activeClasses}`;
            btn.addEventListener('click', () => {
                currentIndex = idx;
                renderQuestion();
            });
            el.matrix.appendChild(btn);
        });
    }

    function renderQuestion() {
        const q = questions[currentIndex];
        el.qNumberBadge.textContent = `Soal No. ${q.order} dari ${questions.length}`;
        el.qCategoryBadge.textContent = q.category === 'SKB_PLP' ? 'SKB PLP' : q.category;
        el.qSubtopicBadge.textContent = q.subtopic;
        el.qDifficultyBadge.textContent = q.difficulty === 'hots' ? 'HOTS' : 'Medium';

        if (q.is_unsure) {
            el.qStateBadge.textContent = q.selected_option ? `Ragu-ragu (${q.selected_option})` : 'Ragu-ragu (Kosong)';
            el.qStateBadge.className = 'rounded-md bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900';
        } else if (q.selected_option) {
            el.qStateBadge.textContent = `Terjawab (${q.selected_option})`;
            el.qStateBadge.className = 'rounded-md bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800';
        } else {
            el.qStateBadge.textContent = 'Belum Dijawab';
            el.qStateBadge.className = 'rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600';
        }

        el.qText.textContent = q.question_text;

        // Render options A-E
        el.optionsContainer.innerHTML = '';
        for (const key of ['A', 'B', 'C', 'D', 'E']) {
            const optionText = q.options[key] ?? '';
            const isSelected = q.selected_option === key;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = isSelected
                ? 'flex w-full cursor-pointer items-start gap-3.5 rounded-xl border-2 border-blue-600 bg-blue-50/70 p-4 text-left transition'
                : 'flex w-full cursor-pointer items-start gap-3.5 rounded-xl border border-slate-200 bg-white p-4 text-left transition hover:border-slate-400 hover:bg-slate-50';

            const badge = document.createElement('span');
            badge.className = isSelected
                ? 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white'
                : 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-700';
            badge.textContent = key;

            const textSpan = document.createElement('span');
            textSpan.className = 'text-sm leading-relaxed text-slate-800';
            textSpan.textContent = optionText;

            btn.appendChild(badge);
            btn.appendChild(textSpan);
            btn.addEventListener('click', () => selectOption(key));
            el.optionsContainer.appendChild(btn);
        }

        el.clearOptionBtn.disabled = !q.selected_option;
        el.prevBtn.disabled = currentIndex === 0;
        el.nextBtn.disabled = currentIndex === questions.length - 1;

        if (q.is_unsure) {
            el.unsureBtn.textContent = 'Batalkan Ragu-ragu';
            el.unsureBtn.className = 'cursor-pointer rounded-xl border border-amber-600 bg-amber-400 px-4 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-amber-300';
        } else {
            el.unsureBtn.textContent = 'Simpan & Ragu-ragu';
            el.unsureBtn.className = 'cursor-pointer rounded-xl border border-amber-400 bg-amber-100 px-4 py-2.5 text-sm font-semibold text-amber-900 transition hover:bg-amber-200';
        }

        renderStatsAndMatrix();
    }

    async function persistQuestionState(q) {
        el.saveStatus.textContent = 'Menyimpan ke SQLite...';
        el.saveStatus.className = 'font-medium text-amber-700';

        try {
            const resp = await fetch(saveUrl, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    attempt_question_id: q.attempt_question_id,
                    selected_option: q.selected_option,
                    is_unsure: q.is_unsure,
                }),
            });

            if (resp.status === 409) {
                const expiredData = await resp.json();
                window.location.href = expiredData.redirect_url;
                return;
            }

            if (!resp.ok) {
                throw new Error('Gagal menyimpan jawaban.');
            }

            const data = await resp.json();
            el.saveStatus.textContent = `Tersimpan otomatis (${data.saved_at})`;
            el.saveStatus.className = 'font-medium text-emerald-700';
        } catch (err) {
            el.saveStatus.textContent = 'Gagal sinkronisasi, coba klik ulang';
            el.saveStatus.className = 'font-medium text-rose-600';
        }
    }

    function selectOption(optionKey) {
        if (isSubmitting) return;
        const q = questions[currentIndex];
        q.selected_option = optionKey;
        renderQuestion();
        persistQuestionState(q);
    }

    el.clearOptionBtn.addEventListener('click', () => {
        if (isSubmitting) return;
        const q = questions[currentIndex];
        q.selected_option = null;
        renderQuestion();
        persistQuestionState(q);
    });

    el.unsureBtn.addEventListener('click', () => {
        if (isSubmitting) return;
        const q = questions[currentIndex];
        q.is_unsure = !q.is_unsure;
        renderQuestion();
        persistQuestionState(q);
    });

    el.prevBtn.addEventListener('click', () => {
        if (currentIndex > 0) {
            currentIndex--;
            renderQuestion();
        }
    });

    el.nextBtn.addEventListener('click', () => {
        if (currentIndex < questions.length - 1) {
            currentIndex++;
            renderQuestion();
        }
    });

    function openSubmitModal() {
        const stats = computeStats();
        el.modalAnswered.textContent = stats.answered;
        el.modalUnanswered.textContent = stats.unanswered;
        el.modalUnsure.textContent = stats.unsure;

        if (stats.unanswered > 0 || stats.unsure > 0) {
            el.modalWarning.classList.remove('hidden');
        } else {
            el.modalWarning.classList.add('hidden');
        }

        el.submitModal.classList.remove('hidden');
        el.submitModal.classList.add('flex');
    }

    function closeSubmitModal() {
        el.submitModal.classList.add('hidden');
        el.submitModal.classList.remove('flex');
    }

    document.getElementById('open-submit-modal-top').addEventListener('click', openSubmitModal);
    document.getElementById('open-submit-modal-side').addEventListener('click', openSubmitModal);
    document.getElementById('cancel-submit-btn').addEventListener('click', closeSubmitModal);

    el.finalSubmitForm.addEventListener('submit', () => {
        isSubmitting = true;
    });

    // Keyboard shortcuts (A-E, ArrowLeft, ArrowRight)
    document.addEventListener('keydown', (e) => {
        if (isSubmitting || !el.submitModal.classList.contains('hidden')) return;
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

        const key = e.key.toUpperCase();
        if (['A', 'B', 'C', 'D', 'E'].includes(key) && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            selectOption(key);
        } else if (e.key === 'ArrowLeft' && currentIndex > 0) {
            e.preventDefault();
            currentIndex--;
            renderQuestion();
        } else if (e.key === 'ArrowRight' && currentIndex < questions.length - 1) {
            e.preventDefault();
            currentIndex++;
            renderQuestion();
        }
    });

    renderQuestion();
    updateTimer();
    setInterval(updateTimer, 500);
});
</script>
@endpush
