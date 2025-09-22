<x-filament-panels::page>
    @if (session()->has('error'))
        <div class="alert alert-danger mb-4">
            {{ session('error') }}
        </div>
    @endif
    
    <form wire:submit.prevent="save" id="site-settings-form" enctype="multipart/form-data">
        @csrf
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        
        {{ $this->form }}

        <div class="filament-page-actions mt-6">
            <x-filament::button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove>{{ __('admin.save_settings') }}</span>
                <span wire:loading>{{ __('admin.saving') }}...</span>
            </x-filament::button>
        </div>
    </form>
    
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Set CSRF token for all AJAX requests
            window.Laravel = {
                csrfToken: '{{ csrf_token() }}'
            };
            
            // Set CSRF token in Axios if available
            if (typeof axios !== 'undefined') {
                axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            }
            
            // Set CSRF token for jQuery AJAX if available
            if (typeof $ !== 'undefined') {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
            }
            
            // Ensure Livewire file uploads work properly
            if (typeof Livewire !== 'undefined') {
                Livewire.on('fileUploadError', (error) => {
                    console.error('File upload error:', error);
                    alert('File upload failed. Please try again.');
                });
                
                // Handle file upload events
                Livewire.hook('message.sent', (message, component) => {
                    // Add CSRF token to Livewire requests
                    message.updateQueue = message.updateQueue || [];
                });
                
                Livewire.hook('message.failed', (message, component) => {
                    console.error('Livewire message failed:', message);
                    if (message.response && message.response.status === 419) {
                        alert('Session expired. Please refresh the page and try again.');
                        window.location.reload();
                    }
                });
            }
        });
    </script>
    @endpush
</x-filament-panels::page>
