<?php

namespace App\Filament\Admin\Resources\AdminUserResource\Pages;

use App\Filament\Admin\Resources\AdminUserResource;
use App\Models\AdminInvitation;
use App\Notifications\AdminInvitationNotification;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ListAdminUsers extends ListRecords
{
    protected static string $resource = AdminUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('invite')
                ->label('Invite New Admin')
                ->icon('heroicon-o-envelope')
                ->form([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
                    Forms\Components\Select::make('role')
                        ->options(fn () => Role::query()->where('guard_name', 'admin')->pluck('name', 'name')->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $token = Str::random(48);
                    $invitation = AdminInvitation::updateOrCreate(
                        ['email' => $data['email']],
                        [
                            'invited_by_admin_id' => auth('admin')->id(),
                            'name' => $data['name'],
                            'role' => $data['role'],
                            'token_hash' => Hash::make($token),
                            'expires_at' => now()->addHours(48),
                            'accepted_at' => null,
                        ],
                    );

                    $url = URL::temporarySignedRoute('admin.invitation.accept', now()->addHours(48), ['invitation' => $invitation->id, 'token' => $token]);
                    NotificationFacade::route('mail', $data['email'])->notify(new AdminInvitationNotification($url));

                    Notification::make()->title('Invitation sent')->success()->send();
                }),
        ];
    }
}
