<?php

declare(strict_types=1);

namespace App\Enum;

enum NotificationType: string
{
    case ForumReply = 'forum_reply';
    case FriendAdd = 'friend_add';
    case FriendDelete = 'friend_delete';
    case FriendFileAdd = 'friend_file_add';
    case FriendGistAdd = 'friend_gist_add';
}
