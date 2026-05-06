<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div class="p-4 bg-primary-50 rounded-lg">
            <div class="text-2xl font-bold text-primary-600">{{ $stats['total_samples'] ?? 0 }}</div>
            <div class="text-sm text-primary-700">Total Samples</div>
        </div>
        <div class="p-4 bg-success-50 rounded-lg">
            <div class="text-2xl font-bold text-success-600">{{ $stats['active_samples'] ?? 0 }}</div>
            <div class="text-sm text-success-700">Active Protection</div>
        </div>
    </div>

    <div class="p-4 bg-warning-50 rounded-lg">
        <div class="text-2xl font-bold text-warning-600">{{ $stats['verified_samples'] ?? 0 }}</div>
        <div class="text-sm text-warning-700">Verified Samples</div>
    </div>

    @if(!empty($stats['by_category']))
        <div>
            <h4 class="font-semibold text-gray-700 mb-2">By Category</h4>
            <div class="space-y-1">
                @foreach($stats['by_category'] as $category => $count)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">{{ ucfirst($category) }}</span>
                        <span class="font-medium text-gray-900">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>