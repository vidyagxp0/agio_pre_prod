<h3>Attachments Preview</h3>


{{-- @if ($data->document_content->pvpattachement)
    @foreach (json_decode($data->document_content->pvpattachement) as $file)
        <iframe src="{{ secure_asset('upload/' . $file) }}#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="600px" style="border: none;"></iframe>
    @endforeach
@endif --}}



@if (!empty($data->document_content->pvpattachement))
    @foreach ((array) json_decode($data->document_content->pvpattachement, true) as $file)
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