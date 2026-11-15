<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Models\User;
use App\Support\Access\AccessGuard;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->rule(Password::defaults())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Leave empty to keep the current password.' : null),
                        Select::make('roles')
                            ->multiple()
                            ->required()
                            ->default(['user'])
                            ->options(fn (): array => static::roleOptions())
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (array_diff((array) $value, array_keys(static::roleOptions())) !== []) {
                                    $fail('You are not allowed to assign one of the selected roles.');
                                }
                            })
                            ->helperText('Only roles you are allowed to assign are listed.'),
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return [];
        }

        return app(AccessGuard::class)->assignableRoleNames($actor)
            ->mapWithKeys(fn (string $name): array => [$name => Str::headline($name)])
            ->all();
    }
}
