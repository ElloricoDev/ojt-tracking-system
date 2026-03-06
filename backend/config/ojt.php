<?php

return [
    'late_cutoff' => env('OJT_LATE_CUTOFF', '08:15:00'),
    'geofence' => [
        'center_lat' => env('OJT_GEOFENCE_CENTER_LAT', 0),
        'center_lng' => env('OJT_GEOFENCE_CENTER_LNG', 0),
        'radius_meters' => env('OJT_GEOFENCE_RADIUS_METERS', 5000),
    ],
];
