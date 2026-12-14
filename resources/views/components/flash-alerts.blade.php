@if (session('success'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-[#BBF7D0] bg-[#DCFCE7]/70 px-4 py-3.5 text-sm text-[#166534]">
        <i data-lucide="check-circle-2" class="mt-0.5 h-5 w-5 shrink-0"></i>
        <div class="font-medium">{{ session('success') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-[#FECACA] bg-[#FEE2E2]/80 px-4 py-3.5 text-sm text-[#991B1B]">
        <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
        <div class="font-medium">{{ session('error') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-xl border border-[#FECACA] bg-[#FEE2E2]/80 px-4 py-3.5 text-sm text-[#991B1B]">
        <div class="flex items-center gap-2 font-semibold">
            <i data-lucide="shield-alert" class="h-4 w-4 shrink-0"></i>
            <span>Terjadi kesalahan validasi:</span>
        </div>
        <ul class="mt-1.5 list-disc space-y-0.5 pl-6">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
