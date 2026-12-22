<?php

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Document = 'document';
    case Sticker = 'sticker';
    case Location = 'location';
    case Template = 'template';
    case Reaction = 'reaction';
    case Button = 'button';
    case Interactive = 'interactive';
    case Unknown = 'unknown';
    case System = 'system';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Image => 'Image',
            self::Video => 'Video',
            self::Audio => 'Audio',
            self::Document => 'Document',
            self::Sticker => 'Sticker',
            self::Location => 'Location',
            self::Template => 'Template',
            self::Reaction => 'Reaction',
            self::Button => 'Button reply',
            self::Interactive => 'Interactive reply',
            self::Unknown => 'Other',
            self::System => 'Notice',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Text => 'slate',
            self::Image => 'slate',
            self::Video => 'slate',
            self::Audio => 'slate',
            self::Document => 'slate',
            self::Sticker => 'slate',
            self::Location => 'slate',
            self::Template => 'blue',
            self::Reaction => 'slate',
            self::Button => 'slate',
            self::Interactive => 'slate',
            self::Unknown => 'slate',
            self::System => 'amber',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public static function fromWhatsapp(?string $type): self
    {
        return self::tryFrom((string) $type) ?? self::Unknown;
    }

    public function hasMediaFile(): bool
    {
        return in_array($this, [self::Image, self::Video, self::Audio, self::Document, self::Sticker], true);
    }

    /** Short text used in chat lists when a message has no text. */
    public function preview(): string
    {
        return match ($this) {
            self::Image => '📷 Photo', self::Video => '🎥 Video', self::Audio => '🎤 Voice message', self::Document => '📄 Document',
            self::Sticker => '🙂 Sticker', self::Location => '📍 Location', self::Template => '📨 Template', default => 'Message',
        };
    }
}
