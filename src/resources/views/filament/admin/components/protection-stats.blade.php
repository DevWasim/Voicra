<div class="admin-stack">
    <div class="admin-stat-grid">
        <div class="admin-stat-card">
            <div class="admin-stat-value">{{ $stats['total_samples'] ?? 0 }}</div>
            <div class="admin-stat-label">Total Samples</div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-value">{{ $stats['active_samples'] ?? 0 }}</div>
            <div class="admin-stat-label">Active Protection</div>
        </div>
        <div class="admin-stat-card admin-stat-card-wide">
            <div class="admin-stat-value">{{ $stats['verified_samples'] ?? 0 }}</div>
            <div class="admin-stat-label">Verified Samples</div>
        </div>
    </div>

    @if(!empty($stats['by_category']))
        <div>
            <h4 class="admin-category-title">By Category</h4>
            <div class="admin-category-list">
                @foreach($stats['by_category'] as $category => $count)
                    <div class="admin-category-row">
                        <span>{{ ucfirst($category) }}</span>
                        <span class="admin-category-count">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
