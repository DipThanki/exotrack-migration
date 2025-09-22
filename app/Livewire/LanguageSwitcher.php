<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LanguageSwitcher extends Component
{
    public $locale;

    public function mount()
    {
        $this->locale = Session::get('locale', config('app.locale'));
    }

    public function switchLanguage($lang)
    {
        $this->locale = $lang;
        Session::put('locale', $lang);
        App::setLocale($lang);

        // Force page reload so Filament uses new language
        return redirect(request()->header('Referer') ?? url()->current());
    }

    public function render()
    {
        return view('livewire.language-switcher');
    }
}
