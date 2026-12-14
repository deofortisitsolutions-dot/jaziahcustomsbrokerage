<?php

return [
    'face_match_threshold' => (float) env('HR_FACE_MATCH_THRESHOLD', 0.5),
    'face_identity_margin' => (float) env('HR_FACE_IDENTITY_MARGIN', 0.08),
    'maximum_location_accuracy_meters' => (float) env('HR_MAX_LOCATION_ACCURACY_METERS', 150),
    'minimum_clock_out_seconds' => (int) env('HR_MIN_CLOCK_OUT_SECONDS', 60),
];
