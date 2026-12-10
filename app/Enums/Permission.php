<?php

namespace App\Enums;

/**
 * Modules a regular administrator can be granted.
 * User management, global settings and activity logs are reserved to the Super Admin.
 */
enum Permission: string
{
    case Tours = 'tours';
    case Taxonomies = 'taxonomies';
    case Bookings = 'bookings';
    case Inquiries = 'inquiries';
    case Reviews = 'reviews';
    case Media = 'media';
    case Content = 'content';
    case Seo = 'seo';
    case Analytics = 'analytics';

    public function label(): string
    {
        return match ($this) {
            self::Tours => 'Tours & excursions (options, itineraries, FAQs, prices)',
            self::Taxonomies => 'Categories & destinations',
            self::Bookings => 'Bookings & PDF confirmations',
            self::Inquiries => 'Inquiries & contact messages',
            self::Reviews => 'Review moderation',
            self::Media => 'Media library',
            self::Content => 'Homepage, pages & menus',
            self::Seo => 'SEO & redirects',
            self::Analytics => 'Website analytics (visitors, page views, sources)',
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
