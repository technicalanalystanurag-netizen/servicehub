{{-- Document Viewer Component with Zoom/Rotate/Download --}}
@props([
    'document',
    'title' => 'Document Preview',
    'showControls' => true,
    'class' => '',
])

<div class="document-viewer {{ $class }}" data-document-id="{{ $document->id ?? 'new' }}">
    <div class="bg-white border border-saas-border rounded-2xl overflow-hidden shadow-sm">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 border-b border-saas-border bg-saas-bg/50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-saas-navy/10 flex items-center justify-center">
                    <i data-lucide="{{ $document->mime_type ?? 'file' }}" class="w-5 h-5 text-saas-navy"></i>
                </div>
                <div>
                    <h3 class="font-display text-lg font-semibold text-saas-navy">{{ $title }}</h3>
                    <p class="text-xs text-saas-slate">{{ $document->original_name ?? $document->original_name ?? 'Document' }}</p>
                </div>
            </div>
            
            @if($showControls)
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="doc-zoom-out btn-icon" title="Zoom out" aria-label="Zoom out">
                    <i data-lucide="zoom-out" class="w-4 h-4"></i>
                </button>
                <button type="button" class="doc-zoom-in btn-icon" title="Zoom in" aria-label="Zoom in">
                    <i data-lucide="zoom-in" class="w-4 h-4"></i>
                </button>
                <button type="button" class="doc-rotate-left btn-icon" title="Rotate left" aria-label="Rotate left">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </button>
                <button type="button" class="doc-rotate-right btn-icon" title="Rotate right" aria-label="Rotate right">
                    <i data-lucide="rotate-cw" class="w-4 h-4"></i>
                </button>
                <button type="button" class="doc-reset btn-icon" title="Reset view" aria-label="Reset view">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </button>
                <button type="button" class="doc-fullscreen btn-icon" title="Fullscreen" aria-label="Fullscreen">
                    <i data-lucide="maximize" class="w-4 h-4"></i>
                </button>
                <a href="{{ $document->url ?? route('documents.download', ['encrypted_path' => $document->file_path]) }}" 
                   class="btn-icon" title="Download" aria-label="Download" download>
                    <i data-lucide="download" class="w-4 h-4"></i>
                </a>
            @endif
        </div>

        <!-- Viewer Container -->
        <div class="relative bg-saas-bg/50 min-h-[400px] max-h-[70vh] overflow-hidden">
            @if(str_contains($document->mime_type ?? '', 'pdf'))
                <div class="w-full h-full">
                    <iframe 
                        src="{{ $document->url ?? route('documents.stream', ['encrypted_path' => $document->file_path]) }}#toolbar=0&navpanes=0&scrollbar=1"
                        class="w-full h-full border-0"
                        title="{{ $document->original_name }}"
                        loading="lazy">
                    </iframe>
                </div>
            @elseif(str_starts_with($document->mime_type ?? '', 'image/'))
                <div class="doc-image-container w-full h-full flex items-center justify-center p-4 overflow-auto">
                    <img 
                        id="doc-image-{{ $document->id ?? 'preview' }}"
                        src="{{ $document->url ?? route('documents.stream', ['encrypted_path' => $document->file_path]) }}"
                        alt="{{ $document->original_name }}"
                        class="doc-image max-w-full max-h-[70vh] object-contain"
                        style="transform-origin: center center;"
                    >
                </div>
            @else
                <div class="flex items-center justify-center h-full p-8 text-center">
                    <i data-lucide="file" class="w-16 h-16 text-saas-slate/50 mb-4"></i>
                    <p class="text-saas-slate">Preview not available for this file type</p>
                    <a href="{{ $document->url ?? route('documents.download', ['encrypted_path' => $document->file_path]) }}" 
                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-saas-orange-text underline-offset-2 hover:underline">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        Download file
                    </a>
                </div>
            @endif
        </div>

        <!-- Zoom indicator -->
        @if($showControls)
        <div class="doc-zoom-indicator px-4 py-2 text-center text-xs text-saas-slate bg-saas-bg/50 border-t border-saas-border hidden">
            Zoom: <span class="doc-zoom-level font-mono text-saas-navy">100%</span>
        </div>
        @endif
    </div>

    {{-- Fullscreen Modal --}}
    <div id="doc-fullscreen-modal-{{ $document->id ?? 'preview' }}" class="fixed inset-0 z-50 hidden bg-black/95 flex items-center justify-center" role="dialog" aria-modal="true" aria-labelledby="fs-title-{{ $document->id ?? 'preview' }}">
        <button type="button" class="fixed top-4 right-4 z-10 p-2 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors" aria-label="Close fullscreen">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        
        <div class="w-full h-full flex flex-col items-center justify-center p-4 relative">
            <div class="flex items-center justify-between w-full max-w-4xl mb-4 px-4">
                <h3 id="fs-title-{{ $document->id ?? 'preview' }}" class="text-white font-semibold">{{ $document->original_name ?? 'Document' }}</h3>
                <div class="flex items-center gap-2">
                    <button type="button" class="doc-zoom-out fs-btn-icon" aria-label="Zoom out"><i data-lucide="zoom-out" class="w-5 h-5"></i></button>
                    <button type="button" class="doc-zoom-in fs-btn-icon" aria-label="Zoom in"><i data-lucide="zoom-in" class="w-5 h-5"></i></button>
                    <button type="button" class="doc-rotate-left fs-btn-icon" aria-label="Rotate left"><i data-lucide="rotate-ccw" class="w-5 h-5"></i></button>
                    <button type="button" class="doc-rotate-right fs-btn-icon" aria-label="Rotate right"><i data-lucide="rotate-cw" class="w-5 h-5"></i></button>
                    <button type="button" class="doc-reset fs-btn-icon" aria-label="Reset"><i data-lucide="refresh-cw" class="w-5 h-5"></i></button>
                    <a href="{{ $document->url ?? route('documents.download', ['encrypted_path' => $document->file_path]) }}" class="fs-btn-icon" download><i data-lucide="download" class="w-5 h-5"></i></a>
                </div>
            </div>
            
            <div class="flex-1 overflow-auto flex items-center justify-center p-4 relative" style="background: radial-gradient(ellipse at center, #1a1a2e 0%, #000 100%);">
                @if(str_contains($document->mime_type ?? '', 'pdf'))
                    <iframe 
                        src="{{ $document->url ?? route('documents.stream', ['encrypted_path' => $document->file_path]) }}#toolbar=1&navpanes=1&scrollbar=1"
                        class="w-full h-full border-0 rounded-lg shadow-2xl"
                        title="{{ $document->original_name }}"
                        allowfullscreen>
                    </iframe>
                @elseif(str_starts_with($document->mime_type ?? '', 'image/'))
                    <img 
                        id="fs-image-{{ $document->id ?? 'preview' }}"
                        src="{{ $document->url ?? route('documents.stream', ['encrypted_path' => $document->file_path]) }}"
                        alt="{{ $document->original_name }}"
                        class="max-w-full max-h-full object-contain"
                        style="transform-origin: center center;"
                    >
                @else
                    <div class="text-center text-white/50">
                        <i data-lucide="file" class="w-16 h-16 mx-auto mb-4 opacity-50"></i>
                        <p>Preview not available in fullscreen</p>
                        <a href="{{ $document->url ?? route('documents.download', ['encrypted_path' => $document->file_path]) }}" class="mt-4 inline-flex items-center gap-2 text-saas-orange-text underline">
                            <i data-lucide="download" class="w-4 h-4"></i> Download file
                        </a>
                    </div>
                @endif
            </div>
            
            <div class="fixed bottom-4 left-1/2 -translate-x-1/2 text-white/60 text-sm">
                Press <kbd class="px-2 py-0.5 bg-white/10 rounded">Esc</kbd> to close
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Document viewer state
    const viewers = document.querySelectorAll('.document-viewer');
    
    viewers.forEach(viewer => {
        const docId = viewer.dataset.documentId;
        const image = viewer.querySelector('.doc-image, #fs-image-preview');
        const zoomIndicator = viewer.querySelector('.doc-zoom-level');
        const zoomOutBtn = viewer.querySelector('.doc-zoom-out');
        const zoomInBtn = viewer.querySelector('.doc-zoom-in');
        const rotateLeftBtn = viewer.querySelector('.doc-rotate-left');
        const rotateRightBtn = viewer.querySelector('.doc-rotate-right');
        const resetBtn = viewer.querySelector('.doc-reset');
        const fullscreenBtn = viewer.querySelector('.doc-fullscreen');
        const fullscreenModal = document.getElementById(`doc-fullscreen-modal-${docId}`);
        const fsImage = document.getElementById(`fs-image-${docId}`);
        const fsCloseBtn = fullscreenModal?.querySelector('[aria-label="Close fullscreen"]');
        const fsZoomOut = fullscreenModal?.querySelector('.doc-zoom-out');
        const fsZoomIn = fullscreenModal?.querySelector('.doc-zoom-in');
        const fsRotateLeft = fullscreenModal?.querySelector('.doc-rotate-left');
        const fsRotateRight = fullscreenModal?.querySelector('.doc-rotate-right');
        const fsReset = fullscreenModal?.querySelector('.doc-reset');
        const fsClose = fullscreenModal?.querySelector('[aria-label="Close fullscreen"]');
        
        // State
        let scale = 1;
        let rotation = 0;
        let isFullscreen = false;
        
        const imageElement = viewer.querySelector('.doc-image');
        const fsImageElement = fullscreenModal?.querySelector('#fs-image-preview');
        
        function updateTransform(element, s, r) {
            if (!element) return;
            element.style.transform = `scale(${s}) rotate(${r}deg)`;
        }
        
        function updateZoomIndicator() {
            if (zoomIndicator) {
                zoomIndicator.textContent = Math.round(scale * 100) + '%';
            }
        }
        
        function zoomIn() {
            scale = Math.min(scale * 1.25, 5);
            const target = imageElement || fsImageElement;
            updateTransform(target, scale, rotation);
            updateZoomIndicator();
        }
        
        function zoomOut() {
            scale = Math.max(scale / 1.25, 0.2);
            const target = imageElement || fsImageElement;
            updateTransform(target, scale, rotation);
            updateZoomIndicator();
        }
        
        function rotateLeft() {
            rotation = (rotation - 90) % 360;
            const target = imageElement || fsImageElement;
            updateTransform(target, scale, rotation);
        }
        
        function rotateRight() {
            rotation = (rotation + 90) % 360;
            const target = imageElement || fsImageElement;
            updateTransform(target, scale, rotation);
        }
        
        function resetView() {
            scale = 1;
            rotation = 0;
            const target = imageElement || fsImageElement;
            updateTransform(target, scale, rotation);
            updateZoomIndicator();
        }
        
        function openFullscreen() {
            if (!fullscreenModal) return;
            isFullscreen = true;
            fullscreenModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            
            // Sync state to fullscreen image
            if (fsImageElement && imageElement) {
                fsImageElement.style.transform = imageElement.style.transform;
            }
        }
        
        function closeFullscreen() {
            if (!fullscreenModal) return;
            isFullscreen = false;
            fullscreenModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
        
        // Event listeners
        zoomInBtn?.addEventListener('click', () => {
            if (isFullscreen && fsImageElement) {
                scale = Math.min(scale * 1.25, 5);
                updateTransform(fsImageElement, scale, rotation);
            } else if (imageElement) {
                zoomIn();
            }
        });
        
        zoomOutBtn?.addEventListener('click', () => {
            if (isFullscreen && fsImageElement) {
                scale = Math.max(scale / 1.25, 0.2);
                updateTransform(fsImageElement, scale, rotation);
            } else if (imageElement) {
                zoomOut();
            }
        });
        
        rotateLeftBtn?.addEventListener('click', () => {
            if (isFullscreen && fsImageElement) {
                rotation = (rotation - 90) % 360;
                updateTransform(fsImageElement, scale, rotation);
            } else if (imageElement) {
                rotateLeft();
            }
        });
        
        rotateRightBtn?.addEventListener('click', () => {
            if (isFullscreen && fsImageElement) {
                rotation = (rotation + 90) % 360;
                updateTransform(fsImageElement, scale, rotation);
            } else if (imageElement) {
                rotateRight();
            }
        });
        
        resetBtn?.addEventListener('click', () => {
            if (isFullscreen && fsImageElement) {
                scale = 1;
                rotation = 0;
                updateTransform(fsImageElement, scale, rotation);
            } else {
                resetView();
            }
        });
        
        fullscreenBtn?.addEventListener('click', openFullscreen);
        fsCloseBtn?.addEventListener('click', closeFullscreen);
        
        // Fullscreen modal controls
        fsZoomOut?.addEventListener('click', () => {
            scale = Math.max(scale / 1.25, 0.2);
            updateTransform(fsImageElement, scale, rotation);
        });
        
        fsZoomIn?.addEventListener('click', () => {
            scale = Math.min(scale * 1.25, 5);
            updateTransform(fsImageElement, scale, rotation);
        });
        
        fsRotateLeft?.addEventListener('click', () => {
            rotation = (rotation - 90) % 360;
            updateTransform(fsImageElement, scale, rotation);
        });
        
        fsRotateRight?.addEventListener('click', () => {
            rotation = (rotation + 90) % 360;
            updateTransform(fsImageElement, scale, rotation);
        });
        
        fsReset?.addEventListener('click', () => {
            scale = 1;
            rotation = 0;
            updateTransform(fsImageElement, scale, rotation);
        });
        
        fsClose?.addEventListener('click', closeFullscreen);
        
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (!isFullscreen) return;
            
            switch(e.key) {
                case 'Escape':
                    closeFullscreen();
                    break;
                case '+':
                case '=':
                    e.preventDefault();
                    scale = Math.min(scale * 1.25, 5);
                    updateTransform(fsImageElement, scale, rotation);
                    break;
                case '-':
                    e.preventDefault();
                    scale = Math.max(scale / 1.25, 0.2);
                    updateTransform(fsImageElement, scale, rotation);
                    break;
                case 'ArrowLeft':
                    if (e.shiftKey) {
                        e.preventDefault();
                        rotation = (rotation - 90) % 360;
                        updateTransform(fsImageElement, scale, rotation);
                    }
                    break;
                case 'ArrowRight':
                    if (e.shiftKey) {
                        e.preventDefault();
                        rotation = (rotation + 90) % 360;
                        updateTransform(fsImageElement, scale, rotation);
                    }
                    break;
                case '0':
                    if (e.ctrlKey || e.metaKey) {
                        e.preventDefault();
                        scale = 1;
                        rotation = 0;
                        updateTransform(fsImageElement, scale, rotation);
                    }
                    break;
            }
        });
        
        // Close on backdrop click
        fullscreenModal?.addEventListener('click', (e) => {
            if (e.target === fullscreenModal) {
                closeFullscreen();
            }
        });
        
        // Mouse wheel zoom
        viewer.addEventListener('wheel', (e) => {
            if (e.ctrlKey || e.metaKey) {
                e.preventDefault();
                if (e.deltaY < 0) {
                    zoomIn();
                } else {
                    zoomOut();
                }
            }
        }, { passive: false });
        
        fullscreenModal?.addEventListener('wheel', (e) => {
            if (e.ctrlKey || e.metaKey) {
                e.preventDefault();
                if (e.deltaY < 0) {
                    scale = Math.min(scale * 1.1, 5);
                } else {
                    scale = Math.max(scale / 1.1, 0.2);
                }
                updateTransform(fsImageElement, scale, rotation);
            }
        }, { passive: false });
        
        // Double click to fullscreen
        imageElement?.addEventListener('dblclick', openFullscreen);
    });
});
</script>
@endpush

<style>
.document-viewer .btn-icon {
    @apply p-2 rounded-lg bg-white border border-saas-border text-saas-navy hover:bg-saas-bg hover:border-saas-orange transition-colors;
}

.document-viewer .doc-image {
    transition: transform 0.2s ease-out;
    transform-origin: center center;
}

.document-viewer .doc-image-container {
    touch-action: pinch-zoom;
}

#doc-fullscreen-modal-preview .fs-btn-icon {
    @apply p-2 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors;
}

#doc-fullscreen-modal-preview .fs-btn-icon:disabled {
    @apply opacity-50 cursor-not-allowed;
}

#doc-fullscreen-modal-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

@media print {
    .document-viewer {
        @apply border-0 shadow-none;
    }
    
    .document-viewer button,
    .document-viewer .doc-zoom-indicator {
        display: none !important;
    }
}
</style>