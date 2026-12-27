<?php

namespace App\Enums;

enum ManglikStatus: string
{
    case NonManglik = 'non_manglik';
    case Manglik = 'manglik';
    case AnshikManglik = 'anshik_manglik';
    case Unknown = 'unknown';
}
