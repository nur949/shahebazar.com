{{-- Rich text editor for any <textarea class="rich-editor">. Self-hosted TinyMCE (no API key). --}}
@once
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
<script>
tinymce.init({
  selector: 'textarea.rich-editor',
  height: 420,
  menubar: false,
  branding: false,
  promotion: false,
  plugins: 'lists link image table code fullscreen media autoresize preview',
  toolbar: 'undo redo | blocks | bold italic underline forecolor | alignleft aligncenter alignright | bullist numlist | link image media table | removeformat code fullscreen',
  content_style: 'body{font-family:Hind Siliguri,Segoe UI,sans-serif;font-size:15px;line-height:1.7} img{max-width:100%;height:auto}',
  relative_urls: false,
  remove_script_host: false,
  convert_urls: false,
  automatic_uploads: true,
  // Pasted/dragged images are uploaded to the server rather than embedded as base64.
  paste_data_images: true,
  file_picker_types: 'image',
  images_upload_handler: function (blobInfo, progress) {
    return new Promise(function (resolve, reject) {
      const data = new FormData();
      data.append('file', blobInfo.blob(), blobInfo.filename());

      fetch('{{ route('admin.editor.upload') }}', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
        body: data,
      })
        .then(function (res) {
          if (!res.ok) { reject({message: 'Upload failed (HTTP ' + res.status + ')', remove: true}); return null; }
          return res.json();
        })
        .then(function (json) {
          if (!json) return;
          if (!json.location) { reject({message: 'Upload failed: no location returned', remove: true}); return; }
          resolve(json.location);
        })
        .catch(function () { reject({message: 'Upload failed', remove: true}); });
    });
  },
  file_picker_callback: function (cb) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = function () {
      const file = this.files[0];
      const data = new FormData();
      data.append('file', file, file.name);
      fetch('{{ route('admin.editor.upload') }}', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
        body: data,
      })
        .then(r => r.json())
        .then(j => { if (j.location) cb(j.location, {alt: file.name}); })
        .catch(() => {});
    };
    input.click();
  },
});

// TinyMCE keeps its content in an iframe, flush it back before the form posts.
document.querySelectorAll('form').forEach(function (form) {
  form.addEventListener('submit', function () {
    if (window.tinymce) tinymce.triggerSave();
  });
});
</script>
@endpush
@endonce
