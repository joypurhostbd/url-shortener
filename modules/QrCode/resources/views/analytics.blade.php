<x-layouts::app :title="__('QR Code Analytics')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div>
            <a href="{{ route('qr.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Back to QR Codes</a>
        </div>

        <livewire:analytics::subject-stats
            subject-type="qr"
            :subject-id="$qrCode->id"
            :title="'QR Analytics: ' . $qrCode->name"
            :subtitle="'Type: ' . $qrCode->type->label() . ' · ' . route('qr.scan', ['publicId' => $qrCode->public_id])"
            :export-url="$exportUrl"
        />
    </div>
</x-layouts::app>
