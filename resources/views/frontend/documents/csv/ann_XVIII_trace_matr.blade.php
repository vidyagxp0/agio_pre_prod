{{-- @if ($data->document_content->annex_XVIII_trac_matri_attachment)
    @foreach (json_decode($data->document_content->annex_XVIII_trac_matri_attachment) as $file)
        <iframe src="{{ secure_asset('upload/' . $file) }}#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="600px" style="border: none;"></iframe>
    @endforeach
@endif --}}



@if (!empty($data->document_content->annex_XVIII_trac_matri_attachment))
    @foreach ((array) json_decode($data->document_content->annex_XVIII_trac_matri_attachment, true) as $file)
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