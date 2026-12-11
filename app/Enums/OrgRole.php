<?php

namespace App\Enums;

// Represents the user's role in the campus organization
enum OrgRole : string{
    case Admin = 'admin';
    case Member = 'member';
}