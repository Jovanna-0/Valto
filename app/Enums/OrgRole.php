<?php

namespace App\Enums;

// User roles inside a campus organization.
enum OrgRole : string{
    case Admin = 'admin';
    case Member = 'member';
}
