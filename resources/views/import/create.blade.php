<x-app-layout title="Uvoz iz Excela">
    <h1 class="mb-4 text-2xl font-semibold">Uvoz iz Excela</h1>
    <form method="POST" action="{{ route('import.upload') }}" enctype="multipart/form-data" class="card max-w-2xl space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Naloži dosedanjo predlogo računa (.xlsx). Prebrana bosta lista <strong>»Seznam naročnikov«</strong> in <strong>»Cenik storitev«</strong>.
            Najprej dobiš predogled s predlogi (podvojena imena, postavke brez cene, enkratne postavke); v bazo se zapiše šele po potrditvi.
            Uvoz lahko ponoviš – obstoječih zapisov ne podvoji.</p>
        <input type="file" name="file" accept=".xlsx" class="block text-sm" required>
        @error('file')<p class="error">{{ $message }}</p>@enderror
        <button class="btn-primary">Preberi datoteko</button>
    </form>
</x-app-layout>
