@props(['manga', 'lazy' => true])
@if ($manga->cover)
    <img src="{{ $manga->cover }}" alt="Bìa truyện {{ $manga->title }}" @if ($lazy) loading="lazy" @endif>
@else
    <span class="cover-empty"><x-icon name="book" /></span>
@endif
