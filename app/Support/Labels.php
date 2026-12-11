<?php

namespace App\Support;

/**
 * Human-readable, TRANSLATED labels for the fixed values stored in the database
 * (status, availability, role). The database keeps the English codes
 * ('in_progress'); only what the user reads changes with the language.
 */
final class Labels
{
    public static function status(?string $status): string
    {
        return match ($status) {
            'pending' => __('Pending'),
            'accepted' => __('Accepted'),
            'rejected' => __('Rejected'),
            'in_progress' => __('In progress'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
            default => ucfirst(str_replace('_', ' ', (string) $status)),
        };
    }

    public static function availability(?string $value): string
    {
        return match ($value) {
            'available' => __('Available'),
            'busy' => __('Busy'),
            'unavailable' => __('Unavailable'),
            default => ucfirst((string) $value),
        };
    }

    public static function role(?string $role): string
    {
        return match ($role) {
            'admin' => __('Administrator'),
            'customer' => __('Customer'),
            'worker' => __('Worker'),
            default => ucfirst((string) $role),
        };
    }
}
