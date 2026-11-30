{{-- @if ($data->batchManufacturingBmr)
    @foreach (json_decode($data->batchManufacturingBmr) as $file)
        <iframe src="{{ asset('upload/' . $file) }}#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="600px" style="border: none;"></iframe>
    @endforeach
@endif --}}

@if (!empty($data->batchManufacturingBmr))
    @foreach ((array) json_decode($data->batchManufacturingBmr, true) as $file)
        <iframe
            src="{{ route('documents.attachment.preview', [
                'id' => $data->id,
                'file' => $file
            ]) }}#toolbar=0&navpanes=0&scrollbar=0"
            width="100%"
            height="600px"
            style="border: none;">
        </iframe>
    @endforeach
@endif