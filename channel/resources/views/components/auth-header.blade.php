@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-2">
    <span class="h-1.5 w-10 rounded-full border-[1.5px] border-foreground bg-brand-lime"></span>
    <h1 class="text-2xl font-extrabold leading-tight tracking-tight text-foreground sm:text-3xl">{{ $title }}</h1>
    <p class="text-sm leading-6 text-muted-foreground">{{ $description }}</p>
</div>
