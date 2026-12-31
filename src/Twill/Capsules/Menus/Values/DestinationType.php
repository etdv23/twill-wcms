<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Values;

enum DestinationType: string
{
    case None = 'none';
    case Url = 'url';
    case Entity = 'entity';
}
