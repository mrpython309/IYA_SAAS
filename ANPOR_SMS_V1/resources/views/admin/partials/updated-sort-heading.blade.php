<th scope="col" class="zt-updated-sort-heading" aria-sort="{{ $updatedOrder === 'asc' ? 'ascending' : 'descending' }}">
    <a href="{{ request()->fullUrlWithQuery(['updated_order' => $updatedOrder === 'asc' ? 'desc' : 'asc', 'page' => null]) }}" class="zt-table-sort-control">
        <span>Last Updated</span>
        <span aria-hidden="true">{{ $updatedOrder === 'asc' ? '↑' : '↓' }}</span>
    </a>
</th>
