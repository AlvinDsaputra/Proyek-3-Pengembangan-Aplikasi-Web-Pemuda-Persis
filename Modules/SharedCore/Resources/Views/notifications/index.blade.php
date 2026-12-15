<x-app-layout>
    <x-slot name="header">Notifikasi</x-slot>

    <div class="mx-auto max-w-4xl space-y-6 pb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Notifikasi Aplikasi</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Pemberitahuan pengajuan, persetujuan, dan permintaan revisi surat keluar.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink transition-colors hover:border-brand/40 hover:bg-alabaster hover:text-brand-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                    >
                        Tandai Semua Dibaca ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex items-center gap-2">
            <a
                href="{{ route('notifications.index') }}"
                class="inline-flex min-h-[44px] items-center rounded-xl px-4 text-sm font-semibold transition-colors {{ $filter !== 'unread' ? 'bg-pine text-white' : 'border border-stone-line bg-white text-ink-muted hover:text-ink' }}"
            >
                Semua
            </a>
            <a
                href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-sm font-semibold transition-colors {{ $filter === 'unread' ? 'bg-pine text-white' : 'border border-stone-line bg-white text-ink-muted hover:text-ink' }}"
            >
                <span>Belum Dibaca</span>
                @if ($unreadCount > 0)
                    <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-xs tabular-nums {{ $filter === 'unread' ? 'bg-white/20 text-white' : 'bg-brand-soft text-brand-ink' }}">
                        {{ $unreadCount }}
                    </span>
                @endif
            </a>
        </div>

        <section aria-label="Daftar notifikasi" class="surface-card overflow-hidden">
            @if ($notifications->isNotEmpty())
                <ul class="divide-y divide-stone-line">
                    @foreach ($notifications as $notification)
                        @php
                            $isUnread = $notification->read_at === null;
                            $data = is_array($notification->data) ? $notification->data : [];
                            $title = $data['title'] ?? 'Pemberitahuan Surat';
                            $message = $data['message'] ?? '';
                        @endphp
                        <li class="{{ $isUnread ? 'bg-brand-soft/35' : 'bg-white' }}">
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex w-full items-start justify-between gap-4 px-6 py-4 text-left transition-colors hover:bg-alabaster/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($isUnread)
                                                <span class="h-2 w-2 shrink-0 rounded-full bg-brand" aria-hidden="true"></span>
                                            @endif
                                            <p class="text-sm font-semibold text-ink">{{ $title }}</p>
                                            <span class="text-xs tabular-nums text-ink-muted">
                                                {{ $notification->created_at?->diffForHumans() }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ $message }}</p>
                                    </div>

                                    <span class="shrink-0 self-center text-xs font-semibold text-brand-ink">
                                        Buka
                                    </span>
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>

                @if ($notifications->hasPages())
                    <div class="border-t border-stone-line px-6 py-4">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">
                        {{ $filter === 'unread' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi saat ini.' }}
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">
                        Notifikasi akan muncul otomatis saat ada pengajuan, persetujuan, atau permintaan revisi surat keluar.
                    </p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
