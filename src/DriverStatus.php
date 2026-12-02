<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** How far a carrier's API driver is. */
enum DriverStatus: string
{
    /** No driver yet. Drivers are added when a carrier provides documentation and sandbox access. */
    case Planned = 'planned';

    /** A driver is being written. */
    case InProgress = 'in_progress';

    /** A driver ships with the package. */
    case Available = 'available';
}
