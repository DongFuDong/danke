<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Enums;

enum RoomPublishStatus: string
{
    case DRAFT = 'draft';
    case REVIEWING = 'reviewing';
    case PUBLISHED = 'published';
    case UNLISTED = 'unlisted';
}
