@if ($punchoutSession)
    <div class="bg-neutral-900 text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex h-7 items-center bg-brand-400 px-2 text-[11px] font-black uppercase tracking-tight text-neutral-900">
                    Kärcher
                </span>
                <span class="font-semibold">ISS Indonesia · Coupa PunchOut</span>

                @if ($punchoutSession->user_email)
                    <span class="hidden text-neutral-400 sm:inline">{{ $punchoutSession->user_email }}</span>
                @endif

                @if ($punchoutSession->business_unit)
                    <span class="hidden text-neutral-500 md:inline">{{ $punchoutSession->business_unit }}</span>
                @endif

                @if ($punchoutSession->isReadOnly())
                    <span class="border border-amber-400 px-2 py-0.5 font-semibold uppercase tracking-wide text-amber-300">
                        Mode lihat saja
                    </span>
                @endif
            </div>

            <a href="{{ route('cart.index') }}" class="font-semibold text-brand-400 transition hover:text-brand-300">
                Kembali ke Coupa &rarr;
            </a>
        </div>
    </div>
@endif
