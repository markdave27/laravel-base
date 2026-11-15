<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->label('Email address')
                            ->copyable(),
                        TextEntry::make('roles.name')
                            ->label('Roles')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => Str::headline($state)),
                        TextEntry::make('status')
                            ->badge()
                            ->state(fn (User $record): string => $record->isSuspended() ? 'Suspended' : 'Active')
                            ->color(fn (string $state): string => $state === 'Active' ? 'success' : 'danger'),
                        IconEntry::make('email_verified_at')
                            ->label('Email verified')
                            ->boolean()
                            ->state(fn (User $record): bool => $record->email_verified_at !== null),
                        TextEntry::make('created_at')
                            ->dateTime(),
                    ]),
            ]);
    }
}
