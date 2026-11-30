{{-- @if ($data->compressed_air_sys_report)
    @foreach (json_decode($data->compressed_air_sys_report) as $file)
        <iframe src="{{ secure_asset('upload/' . $file) }}#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="600px" style="border: none;"></iframe>
    @endforeach
@endif --}}

@if (!empty($data->compressed_air_sys_report))
    @foreach ((array) json_decode($data->compressed_air_sys_report, true) as $file)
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