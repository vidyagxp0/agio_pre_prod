{{-- @if ($data->ForComANiGasProtocolfile_attach)
    @foreach (json_decode($data->ForComANiGasProtocolfile_attach) as $file)
        <iframe src="{{ secure_asset('upload/' . $file) }}#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="600px" style="border: none;"></iframe>
    @endforeach
@endif --}}


@if (!empty($data->ForComANiGasProtocolfile_attach))
    @foreach ((array) json_decode($data->ForComANiGasProtocolfile_attach, true) as $file)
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