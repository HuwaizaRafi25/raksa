@props(['eyebrow', 'title', 'description', 'icon'])
<section class="raksa-section" aria-labelledby="page-title">
    <div class="flex items-start gap-3">
        <span class="rounded-raksa-md border border-border-default bg-surface p-3 text-text-primary"><x-raksa.icon :name="$icon" class="size-6" /></span>
        <div class="min-w-0 space-y-1">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-text-secondary">{{ $eyebrow }}</p>
            <h1 id="page-title">{{ $title }}</h1>
            <p>{{ $description }}</p>
        </div>
    </div>
</section>
