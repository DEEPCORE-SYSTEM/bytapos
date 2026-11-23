<?php

namespace App\View\Components\Head;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class tinymceConfig extends Component
{
    public function __construct()
    {
    }

    public function render(): View|Closure|string
    {
        return view('components.head.tinymce-config');
    }
}
