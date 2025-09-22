<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\GeneralSetting;
use Filament\Forms;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SiteSettings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;
    use WithFileUploads;

    // Use individual properties for each field to ensure proper binding
    public $formData = [];

    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_management');
    }
    protected static ?int $navigationSort = 1;
    protected static string $view = 'vendor.filament.pages.site-settings';
    //protected static ?string $title = __('admin.dashboard');

    public static function getNavigationLabel(): string
    {
        return __('admin.site_setting');
    }

    // ✅ Page title in header
    public function getTitle(): string
    {
        return __('admin.site_setting');
    }

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('page_SiteSettings') || auth()->user()->can('manage_SiteSettings');
    }

    public function mount(): void
    {
        // Ensure session is started and CSRF token is available
        if (!Session::isStarted()) {
            Session::start();
        }
        
        $fields = GeneralSetting::where('status', 'active')->orderBy('order_number')->get();

        $this->formData = $fields->mapWithKeys(function($field) {
            // For file fields, store the current file path
            if ($field->type === 'file' && $field->value) {
                return [$field->unique_name => $field->value];
            }
            return [$field->unique_name => $field->value];
        })->toArray();

        $this->form->fill($this->formData);
    }

    protected function getFormSchema(): array
    {
        $fields = GeneralSetting::where('status', 'active')->orderBy('order_number')->get();

        return $fields->map(function ($field) {
            // Map unique_name to translation keys
            $labelKey = match($field->unique_name) {
                'site_name' => 'admin.site_name',
                'site_logo' => 'admin.site_logo',
                'small_site_logo' => 'admin.small_site_logo',
                'Favicon' => 'admin.favicon',
                'footer_text' => 'admin.footer_text',
                'ADMIN_EMAIL' => 'admin.admin_email',
                'ADMIN_MOBILE' => 'admin.admin_mobile',
                default => null
            };
            
            $hintKey = match($field->unique_name) {
                'site_name' => 'admin.site_name_hint',
                'site_logo' => 'admin.site_logo_hint',
                'small_site_logo' => 'admin.small_site_logo_hint',
                'Favicon' => 'admin.favicon_hint',
                'footer_text' => 'admin.footer_text_hint',
                'ADMIN_EMAIL' => 'admin.admin_email_hint',
                'ADMIN_MOBILE' => 'admin.admin_mobile_hint',
                default => null
            };
            
            // Use translation if available, otherwise fallback to database value
            $label = $labelKey ? __($labelKey) : $field->label;
            $hint = $hintKey ? __($hintKey) : $field->hint;
            
            // Map types to Filament form components
            return match ($field->type) {
                'text', 'email', 'url', 'number' => Forms\Components\TextInput::make("formData.{$field->unique_name}")
                    ->label($label)
                    ->helperText($hint)
                    ->extraInputAttributes(json_decode($field->extra, true) ?: [])
                    ->required(Str::contains($field->extra ?? '', 'required'))
                    ->numeric($field->type === 'number')
                    ->email($field->type === 'email')
                    ->url($field->type === 'url')
                    ->step(isset(json_decode($field->extra, true)['step']) ? json_decode($field->extra, true)['step'] : null),

                'file' => Forms\Components\FileUpload::make("formData.{$field->unique_name}")
                    ->label($label)
                    ->helperText($hint)
                    ->directory('admin_upload')
                    ->disk('s3')
                    ->image()
                    ->imageEditor()
                    ->maxSize(2048) // 2MB max
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                    ->required(Str::contains($field->extra ?? '', 'required'))
                    ->deleteUploadedFileUsing(function (string $file) {
                        // Custom delete logic if needed
                        if (Storage::disk('s3')->exists($file)) {
                            Storage::disk('s3')->delete($file);
                        }
                    }),

                'select' => Forms\Components\Select::make("formData.{$field->unique_name}")
                    ->label($label)
                    ->helperText($hint)
                    ->options(collect(json_decode($field->options ?? '[]', true))->mapWithKeys(fn($opt) => [$opt['value'] ?? $opt => $opt['name'] ?? $opt])->all())
                    ->required(Str::contains($field->extra ?? '', 'required')),

                'textarea' => Forms\Components\Textarea::make("formData.{$field->unique_name}")
                    ->label($label)
                    ->helperText($hint)
                    ->extraInputAttributes(json_decode($field->extra, true) ?: [])
                    ->required(Str::contains($field->extra ?? '', 'required')),

                default => Forms\Components\TextInput::make("formData.{$field->unique_name}")
                    ->label($label)
                    ->helperText($hint)
                    ->required(Str::contains($field->extra ?? '', 'required')),
            };
        })->toArray();
    }

    public function save(): void
    {
        // Validate the form first
        $data = $this->form->getState();

        foreach ($data['formData'] as $key => $value) {
            $setting = GeneralSetting::where('unique_name', $key)->first();
            if (!$setting) {
                continue;
            }

            // Handle file uploads
            if ($setting->type == 'file') {
                if (is_array($value) && count($value) > 0) {
                    // New file uploaded
                    $this->handleFileUpload($setting, $value);
                } elseif (is_string($value) && !empty($value)) {
                    // File path exists
                    $this->handleFileUpload($setting, $value);
                } elseif ($value instanceof \Livewire\TemporaryUploadedFile) {
                    // Direct file upload
                    $this->handleFileUpload($setting, $value);
                }
            } else {
                // Handle regular fields
                $setting->value = $value;
                $setting->save();
            }
        }

        Notification::make()
            ->success()
            ->title(__('admin.success'))
            ->body(__('admin.site_settings_updated_successfully'))
            ->send();

        // Refresh the form data after save
        $this->mount();
    }

    private function handleFileUpload(GeneralSetting $setting, $value): void
    {
        // If value is null or empty, don't change the current file
        if (empty($value)) {
            return;
        }

        // If it's an array of files (multiple uploads)
        if (is_array($value)) {
            $value = $value[0] ?? null; // Take first file for single upload
        }

        // If it's a TemporaryUploadedFile, process it
        if ($value instanceof TemporaryUploadedFile) {
            // Delete old file if exists
            if ($setting->value && Storage::disk('s3')->exists($setting->value)) {
                Storage::disk('s3')->delete($setting->value);
            }

            // Store the new file
            $path = $value->store('admin_upload', 's3');
            $setting->value = 'storage/' . $path;
            $setting->save();
        }
        // If it's already a stored file path (string), keep it
        elseif (is_string($value) && $value !== $setting->value) {
            $setting->value = $value;
            $setting->save();
        }
    }

    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label(__('admin.save_settings'))
                ->submit('save')
                ->color('primary'),
        ];
    }
}
