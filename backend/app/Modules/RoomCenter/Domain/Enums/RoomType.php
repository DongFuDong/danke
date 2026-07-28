<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Enums;

enum RoomType: string
{
    case BILLIARDS = 'billiards';
    case CHESS_CARD = 'chess_card';
    case ENTERTAINMENT_SPACE = 'entertainment_space';
}
