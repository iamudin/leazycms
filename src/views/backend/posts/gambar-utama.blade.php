{{-- Gambar utama tulisan atau banner: pratinjau dan pemilih berkasnya. --}}
<div class="thumbnail-box">
    <img id="thumb" alt="Gambar {{ $module->title }}" src="{{$post->thumbnail ?? noimage() }}" />
</div>
    <div class="upload-overlay">
        <input accept="image/png,image/jpeg,image/webp,image/gif" type="file"
            class="compress-image form-control-file form-control-sm" name="media" value="" style="display: none;">
    </div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        $('#thumb').data('original-src', $('#thumb').attr('src'));

        $('.upload-overlay').on('change', 'input[type="file"]', function() {
            if (this.files && this.files.length > 0) {
                let file = this.files[0];
                if (file.type.startsWith('image/')) {
                    $('#thumb').attr('src', URL.createObjectURL(file));
                }
            }
        });

        $('.upload-overlay').on('click', '.btn-clear-gmedia', function() {
            $('#thumb').attr('src', $('#thumb').data('original-src'));
        });

        let observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.tagName === 'INPUT' && node.classList.contains('gmedia-hidden')) {
                            let val = node.value;
                            let ext = val.split('.').pop().toLowerCase();
                            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext)) {
                                $('#thumb').attr('src', val);
                            }
                        }
                    });
                }
            });
        });

        let overlayNode = document.querySelector('.upload-overlay');
        if (overlayNode) {
            observer.observe(overlayNode, { childList: true, subtree: true });
        }
    });
</script>
