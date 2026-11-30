<li>
    <span class="node-label">{{ $node['label'] ?? '' }}</span>
    @if (!empty($node['anak']) && is_array($node['anak']))
        <ul class="node-children">
            @foreach ($node['anak'] as $child)
                @include('exports.partials.mindmap-node', ['node' => $child])
            @endforeach
        </ul>
    @endif
</li>
