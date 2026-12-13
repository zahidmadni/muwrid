<?php

namespace App\Support;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Role;

class UiText
{
    public static function role(?string $name): string
    {
        $name ??= 'Member';

        return in_array($name, ['Admin', 'Owner', 'Manager', 'Buyer', 'Viewer', 'Member', 'Platform Admin', 'Courier'], true) ? __($name) : $name;
    }

    public static function action(string $action): string
    {
        return Lang::has('actions.'.$action)
            ? __('actions.'.$action) : str_replace('.', ' / ', $action);
    }

    public static function activity(AdminAction $entry): string
    {
        if (app()->getLocale() === 'en') {
            return $entry->description;
        }
        $subject = $entry->subject;
        $identifier = match (true) {
            $subject instanceof User => $subject->email,
            $subject instanceof Order => $subject->number,
            $subject instanceof Role => self::role($subject->name),
            default => $subject?->name ?? '#'.$entry->subject_id,
        };

        return self::action($entry->action).' · '.$identifier;
    }

    public static function status(string $status): string
    {
        return __(ucfirst(str_replace('_', ' ', $status)));
    }
}
