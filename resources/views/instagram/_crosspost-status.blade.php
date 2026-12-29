@php($crossposts = $draft->crossposts)
@if ($crossposts->isNotEmpty())
    @if ($crossposts->contains(fn ($c) => in_array($c->status, ['queued', 'processing'], true)) && !$draft->isPublishing())
        <meta http-equiv="refresh" content="20">
    @endif
    <x-card>
        <h2 class="font-semibold text-slate-800 mb-3">Platform lain</h2>
        <ul class="space-y-2.5">
            @foreach ($crossposts as $post)
                @php($badge = $post->statusBadge())
                <li class="rounded-xl border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-800">{{ $post->label() }}</span>
                        <x-badge :color="$badge[1]">{{ $badge[0] }}</x-badge>
                    </div>
                    @if ($post->permalink)
                        <a href="{{ $post->permalink }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-1 text-xs font-semibold text-brand-600 underline">Lihat postingan <i class='bx bx-link-external' aria-hidden="true"></i></a>
                    @endif
                    @if ($post->error)
                        <p class="text-xs mt-1 break-words {{ $post->status === 'failed' ? 'text-red-600' : 'text-slate-500' }}">{{ $post->error }}</p>
                    @endif
                    @if (in_array($post->status, ['failed', 'skipped'], true) && $draft->isPublished())
                        <form method="POST" action="{{ route('instagram.drafts.crosspost.retry', [$brand, $draft, $post]) }}" class="mt-2">
                            @csrf
                            <button class="inline-flex items-center min-h-9 px-3 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Coba lagi</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-card>
@endif
