<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

/** The format of a Label. */
enum LabelFormat: string
{
    case Pdf = 'pdf';
    /** ZPL for thermal printers. */
    case Zpl = 'zpl';
    case Png = 'png';
}
