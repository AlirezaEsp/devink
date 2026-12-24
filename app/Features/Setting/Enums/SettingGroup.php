<?php

namespace App\Features\Setting\Enums;

enum SettingGroup: string
{
    case General = 'general';
    case Seo = 'seo';
    case Social = 'social';
    case System = 'system';
}
