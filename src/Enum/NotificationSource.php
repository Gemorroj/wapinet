<?php

declare(strict_types=1);

namespace App\Enum;

enum NotificationSource: string
{
    case ForumTopic = 'forum_topic';
    case User = 'user';
    case File = 'file';
    case Gist = 'gist';
}
