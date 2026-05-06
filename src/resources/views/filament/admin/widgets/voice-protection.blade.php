<div class="grid grid-cols-2 gap-4">
    <div class="p-4 bg-primary-50 rounded-lg">
        <div class="text-3xl font-bold text-primary-600">{{ $getStats()['active'] }}</div>
        <div class="text-sm text-primary-700">Protected Voices</div>
    </div>
    <div class="p-4 bg-success-50 rounded-lg">
        <div class="text-3xl font-bold text-success-600">{{ $getStats()['verified'] }}</div>
        <div class="text-sm text-success-700">Verified</div>
    </div>
    <div class="p-4 bg-warning-50 rounded-lg">
        <div class="text-3xl font-bold text-warning-600">{{ $getStats()['pending'] ?? 0 }}</div>
        <div class="text-sm text-warning-700">Pending Review</div>
    </div>
    <div class="p-4 bg-info-50 rounded-lg">
        <div class="text-3xl font-bold text-info-600">{{ $getStats()['total'] }}</div>
        <div class="text-sm text-info-700">Total Samples</div>
    </div>
</div>

@if(!empty($getStats()['categories']))
    <div class="mt-4">
        <h4 class="text-sm font-semibold text-gray-700 mb-2">By Category</h4>
        <div class="flex flex-wrap gap-2">
            @foreach($getStats()['categories'] as $category => $count)
                <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">
                    {{ ucfirst($category) }}: {{ $count }}
                </span>
            @endforeach
        </div>
    </div>
@endif

<div class="mt-4 flex justify-end">
    <a href="{{ route('filament.admin.resources.protected-voice-samples.index') }}"
       class="text-sm text-primary-600 hover:text-primary-800">
        Manage Protection →
    </a>
</div>