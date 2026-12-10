<div class="row-preview" role="tooltip">
    <div class="row-preview__title">{!! $previewTitle !!}</div>
    @include('partials.rich-text', ['html' => $previewDetails ?? null])
</div>
