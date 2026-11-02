<?php

namespace App\Filament;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/** The AZ / RU / EN tabs used by every translated form. */
class Tr
{
    /** @param array<string, string> $fields name => 'text', 'long' or 'long?' (optional) */
    public static function tabs(array $fields): Tabs
    {
        $tabs = [];
        foreach (['az' => 'Azərbaycan', 'ru' => 'Русский', 'en' => 'English'] as $lang => $label) {
            $inputs = [];
            foreach ($fields as $name => $type) {
                $inputs[] = ($type === 'text' ? TextInput::make("$name.$lang") : Textarea::make("$name.$lang")->rows($name === 'body' ? 16 : 3))
                    ->label(ucfirst(str_replace('_', ' ', $name)))
                    ->required(! str_ends_with($type, '?'));
            }
            $tabs[] = Tab::make($label)->schema($inputs);
        }

        return Tabs::make('Translations')->tabs($tabs)->columnSpanFull();
    }
}
