<?php

namespace App\Enums;

enum ShopifyTopic: string
{
    case OrderCreated = 'orders/create';
    case OrderPaid = 'orders/paid';
    case OrderFulfilled = 'orders/fulfilled';
    case FulfillmentCreated = 'fulfillments/create';
    case OrderCancelled = 'orders/cancelled';
    case CheckoutCreated = 'checkouts/create';
    case CustomerCreated = 'customers/create';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::OrderCreated => 'Order placed',
            self::OrderPaid => 'Order paid',
            self::OrderFulfilled => 'Order fulfilled',
            self::FulfillmentCreated => 'Shipment created (tracking)',
            self::OrderCancelled => 'Order cancelled',
            self::CheckoutCreated => 'Abandoned checkout',
            self::CustomerCreated => 'New customer',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::OrderCreated => 'emerald',
            self::OrderPaid => 'emerald',
            self::OrderFulfilled => 'blue',
            self::FulfillmentCreated => 'blue',
            self::OrderCancelled => 'red',
            self::CheckoutCreated => 'amber',
            self::CustomerCreated => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
