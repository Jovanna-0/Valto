{{--
    Small colored pill for a status. Works for ItemStatus, BorrowStatus, DamageSeverity and DamageReportStatus enums
    (or a plain string). Usage: <x-status-badge :status="$item->status" />
    The label comes from the enum's own label() method, so the text is defined once in the backend.
--}}
@props(['status'])

@php
    // Enums store their raw value ('available', 'pending', ...); plain strings are used as-is.
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $label = method_exists($status, 'label') ? $status->label() : ucfirst($value);

    // Full class strings are written out so Tailwind can detect them.
    $colors = [
        'available'   => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'approved'    => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'returned'    => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'resolved'    => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'minor'       => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
        'moderate'    => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
        'severe'      => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        'open'        => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
        'pending'     => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
        'maintenance' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
        'borrowed'    => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
        'rejected'    => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        'damaged'     => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        'cancelled'   => 'bg-gray-200 text-gray-700 dark:bg-neutral-700 dark:text-gray-300',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold '.($colors[$value] ?? 'bg-gray-200 text-gray-700')]) }}>
    {{ $label }}
</span>
