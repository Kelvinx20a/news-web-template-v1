<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case EDITOR = 'editor';
    case AUTHOR = 'author';

    public function isEditorial(): bool
    {
        return true;
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    public function isEditor(): bool
    {
        return $this === self::EDITOR;
    }

    public function isAuthor(): bool
    {
        return $this === self::AUTHOR;
    }

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::EDITOR => 'Editor',
            self::AUTHOR => 'Author',
        };
    }
}
