@props(['manga'])
<span class="view-count" title="{{ number_format($manga->views, 0, ',', '.') }} lượt đọc"><x-icon name="eye" />{{ number_format($manga->views, 0, ',', '.') }}</span>
