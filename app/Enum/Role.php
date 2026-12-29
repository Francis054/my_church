<?php

namespace App\Enum;

enum Role: string
{
    /** Runs the church account: settings, staff, and everything below. */
    case ADMIN = 'admin';
    /** Records dues and tithes. */
    case TREASURER = 'treasurer';
    /** Keeps the member list, events and announcements. */
    case SECRETARY = 'secretary';
}
