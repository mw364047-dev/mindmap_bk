<li class="mindmap-summary-node">
    <span>{{ $node['label'] ?? '' }}</span>
    @if (!empty($node['anak']) && is_array($node['anak']))
        <ul class="mindmap-summary-node-list mindmap-summary-node-list--nested">
            @foreach ($node['anak'] as $child)
                @include('siswa.ringkasan.partials.node', ['node' => $child])
            @endforeach
        </ul>
    @endif
</li>
